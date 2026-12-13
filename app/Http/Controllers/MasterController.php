<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Audit;
use App\Services\Catalog;
use App\Services\Workbook;

class MasterController
{
    const GROUPS = [
        'customers'=>'مشتریان', 'work_types'=>'انواع کار', 'parties'=>'اشخاص و سازمان‌ها',
        'party_roles'=>'نقش‌های عملیاتی', 'departments'=>'واحدها', 'device_types'=>'انواع دستگاه',
        'production_stages'=>'مراحل تولید', 'workflow_templates'=>'الگوهای گردش کار',
        'priorities'=>'اولویت‌ها', 'device_statuses'=>'وضعیت دستگاه', 'stage_statuses'=>'وضعیت مرحله',
        'operation_types'=>'انواع عملیات',
    ];
    const CODE_GROUPS=['party_roles','device_statuses','stage_statuses'];
    const STATUS_GROUPS=['device_statuses','stage_statuses'];

    public function index(Request $r)
    {
        abort_unless($r->user()->planner(),403);
        $group=$r->query('group','customers');
        abort_unless(is_string($group)&&isset(self::GROUPS[$group]),404);
        $rows=DB::table($group)->orderBy($group==='priorities'?'sort_rank':($group==='production_stages'?'position':'name'))->orderBy('id')->get();
        return view('bases',[
            'group'=>$group,'groups'=>self::GROUPS,'rows'=>$rows,
            'roles'=>DB::table('party_roles')->orderBy('name')->get(),
            'assignments'=>DB::table('people')->get()->groupBy('party_id'),
            'stages'=>DB::table('production_stages')->orderBy('position')->orderBy('id')->get(),
            'steps'=>DB::table('workflow_template_stages')->orderBy('position')->get()->groupBy('template_id'),
            'dependencies'=>DB::table('stage_dependencies')->get()->groupBy('template_id'),
            'departments'=>DB::table('departments')->orderBy('name')->get(),
            'workTypes'=>DB::table('work_types')->orderBy('name')->get(),
            'deviceTypes'=>DB::table('device_types')->orderBy('name')->get(),
        ]);
    }

    private function invalid(string $field,string $message):never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }

    private function rules(string $group,?int $id,$before):array
    {
        $rules=['name'=>['required','string','max:'.(in_array($group,['work_types','operation_types'])?100:(in_array($group,['customers','parties'])?255:150))],'active'=>'required|boolean'];
        if(!in_array($group,['customers','parties']))$rules['name'][]=Rule::unique($group,'name')->ignore($id);
        if(in_array($group,self::CODE_GROUPS))$rules['code']=$id?'prohibited':['required','regex:/^[a-z][a-z0-9_]{0,49}$/',Rule::unique($group,'code')];
        if($group==='party_roles')$rules['entity_scope']='required|in:individual,company,both';
        if(in_array($group,self::STATUS_GROUPS)){
            $rules['semantic']=$id?'prohibited':['required',Rule::in(array_keys(Catalog::SEMANTICS))];
            $rules['color']='required|regex:/^#[0-9a-fA-F]{6}$/';
        }
        if($group==='parties')$rules+=['entity_type'=>'required|in:individual,company,unknown','roles'=>'required|array|min:1|max:100','roles.*'=>['required','distinct','exists:party_roles,code']];
        if($group==='priorities')$rules+=['priority_value'=>$id?'prohibited':['required','integer','min:0','max:100',Rule::unique('priorities','priority_value')],'sort_rank'=>'required|integer|min:0|max:9999','color'=>'required|regex:/^#[0-9a-fA-F]{6}$/'];
        if($group==='production_stages')$rules+=['position'=>['required','integer','min:1','max:999',Rule::unique('production_stages','position')->ignore($id)],'department_id'=>['nullable',Catalog::activeRule('departments','id',$before?->department_id)],'description'=>'nullable|string|max:5000'];
        if($group==='workflow_templates'&&!$id)$rules+=[
            'work_type_id'=>['nullable',Catalog::activeRule('work_types')], 'device_type_id'=>['nullable',Catalog::activeRule('device_types')],
            'stages'=>'required|array|min:1|max:200', 'stages.*'=>'required|array:id,position,weight,required,department_id,dependencies',
            'stages.*.id'=>['required','integer','distinct',Catalog::activeRule('production_stages')],
            'stages.*.position'=>'required|integer|min:1|max:999|distinct', 'stages.*.weight'=>'required|integer|min:1|max:100',
            'stages.*.required'=>'sometimes|boolean','stages.*.department_id'=>['nullable',Catalog::activeRule('departments')],
            'stages.*.dependencies'=>'sometimes|array|max:200','stages.*.dependencies.*'=>'integer|exists:production_stages,id',
        ];
        // Reject unrelated fields instead of validating or silently discarding them.
        foreach(['table','kind','code','semantic','color','entity_type','entity_scope','roles','priority_value','sort_rank','position','department_id','description','work_type_id','device_type_id','stages'] as $field)if(!array_key_exists($field,$rules))$rules[$field]='prohibited';
        return $rules;
    }

    public function save(Request $r,string $group,?int $id=null)
    {
        abort_unless($r->user()->planner(),403);
        abort_unless(isset(self::GROUPS[$group]),404);
        $before=$id?DB::table($group)->where('id',$id)->first():null;
        if($id)abort_unless($before,404);
        if($group==='parties'&&$before?->merged_into_id)$this->invalid('name','هویت ادغام‌شده قابل ویرایش یا فعال‌سازی نیست');
        $v=$r->validate($this->rules($group,$id,$before));
        $v['name']=trim($v['name']);
        if(Workbook::norm($v['name'])==='')$this->invalid('name','نام الزامی است');
        DB::transaction(function()use($group,$id,$v){
            $before=$id?DB::table($group)->where('id',$id)->lockForUpdate()->first():null;
            if($id)abort_unless($before,404);
            $data=['name'=>$v['name'],'active'=>$v['active']];
            $columns=match($group){
                'parties'=>['entity_type'], 'party_roles'=>$id?['entity_scope']:['code','entity_scope'],
                'device_statuses','stage_statuses'=>$id?['color']:['code','semantic','color'],
                'priorities'=>$id?['sort_rank','color']:['priority_value','sort_rank','color'],
                'production_stages'=>['position','department_id','description'],
                'workflow_templates'=>$id?[]:['work_type_id','device_type_id'], default=>[],
            };
            foreach($columns as $col)$data[$col]=$v[$col]??null;
            if($group==='customers'){
                $data['normalized_name']=Workbook::norm($v['name']);
                if(DB::table('customers')->where('normalized_name',$data['normalized_name'])->when($id,fn($q)=>$q->where('id','!=',$id))->exists())$this->invalid('name','مشتری با این نام موجود است');
            }
            // Built-in states remain available as stable defaults. New state semantics never change retroactively.
            if(in_array($group,self::STATUS_GROUPS)&&$before&&array_key_exists($before->code,Catalog::SEMANTICS)&&!$v['active'])$this->invalid('active','وضعیت پایه سیستم قابل غیرفعال‌سازی نیست');
            if($group==='party_roles'&&$before&&$v['entity_scope']!=='both'&&DB::table('people as p')->join('parties as x','x.id','=','p.party_id')->where('p.kind',$before->code)->where('p.assigned',1)->whereNotIn('x.entity_type',['unknown',$v['entity_scope']])->exists())$this->invalid('entity_scope','نوع هویت بعضی دارندگان نقش با این محدودیت سازگار نیست');
            $previous=$before?(array)$before:null;
            if($group==='parties'&&$id)$previous['roles']=DB::table('people')->where('party_id',$id)->get()->all();
            if($id)DB::table($group)->where('id',$id)->update($data);else $id=DB::table($group)->insertGetId($data);
            if($group==='parties')$this->saveRoles($id,$v);
            if($group==='party_roles'&&$before)foreach(DB::table('people')->where('kind',$before->code)->distinct()->pluck('party_id') as $party)Catalog::syncParty($party);
            if($group==='workflow_templates'&&!$before)$this->saveSteps($id,$v['stages']);
            $after=(array)DB::table($group)->where('id',$id)->first();
            if($group==='parties')$after['roles']=DB::table('people')->where('party_id',$id)->get()->all();
            if($group==='workflow_templates'&&!$before)$after['stages']=$v['stages'];
            Audit::log($before?'update':'create',$group,$id,$previous,$after);
        });
        return redirect('/bases?group='.$group)->with('ok','اطلاعات ذخیره شد');
    }

    private function saveRoles(int $id,array $v):void
    {
        $existing=DB::table('people')->where('party_id',$id)->get()->keyBy('kind');
        foreach(DB::table('party_roles')->get() as $role){
            $old=$existing->get($role->code);$selected=in_array($role->code,$v['roles'],true);
            if(!$old&&!$selected)continue;
            if($selected&&$v['entity_type']!=='unknown'&&$role->entity_scope!=='both'&&$role->entity_scope!==$v['entity_type'])$this->invalid('roles','نوع هویت با نقش '.$role->name.' سازگار نیست');
            if($selected&&!$role->active&&(!$old||!$old->assigned))$this->invalid('roles','نقش غیرفعال قابل تخصیص جدید نیست');
            if(DB::table('people')->where('kind',$role->code)->when($old,fn($q)=>$q->where('id','!=',$old->id))->get(['name'])->contains(fn($p)=>mb_strtolower(Workbook::norm($p->name))===mb_strtolower(Workbook::norm($v['name'])))||DB::table('people')->where('kind',$role->code)->where('name',$v['name'])->when($old,fn($q)=>$q->where('id','!=',$old->id))->exists())$this->invalid('name','نام و نقش مشابه موجود است؛ هویت قبلی را بررسی کنید');
            if($old)DB::table('people')->where('id',$old->id)->update(['assigned'=>$selected]);
            else DB::table('people')->insert(['party_id'=>$id,'kind'=>$role->code,'name'=>$v['name'],'assigned'=>true]);
        }
        Catalog::syncParty($id);
    }

    private function saveSteps(int $id,array $steps):void
    {
        $positions=collect($steps)->mapWithKeys(fn($s)=>[(int)$s['id']=>(int)$s['position']]);
        foreach($steps as $s){
            $dept=$s['department_id']??null;
            if(!$dept){$default=DB::table('production_stages')->where('id',$s['id'])->value('department_id');$dept=$default&&DB::table('departments')->where('id',$default)->where('active',1)->exists()?$default:null;}
            DB::table('workflow_template_stages')->insert(['template_id'=>$id,'stage_id'=>$s['id'],'position'=>$s['position'],'weight'=>$s['weight'],'required'=>$s['required']??false,'department_id'=>$dept]);
        }
        foreach($steps as $s)foreach(array_unique($s['dependencies']??[]) as $dep){
            if(!$positions->has((int)$dep)||$positions->get((int)$dep)>=(int)$s['position'])$this->invalid('stages','پیش‌نیاز باید از مراحل انتخاب‌شده و دارای ترتیب کمتر باشد');
            DB::table('stage_dependencies')->insert(['template_id'=>$id,'stage_id'=>$s['id'],'depends_on_stage_id'=>$dep]);
        }
    }

    public function merge(Request $r)
    {
        abort_unless($r->user()->planner(),403);
        $v=$r->validate(['source_id'=>'required|integer|exists:parties,id','target_id'=>'required|integer|different:source_id|exists:parties,id']);
        DB::transaction(function()use($v){
            $parties=DB::table('parties')->whereIn('id',[$v['source_id'],$v['target_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source=$parties[$v['source_id']];$target=$parties[$v['target_id']];
            if(!$source->active||!$target->active)$this->invalid('source_id','هر دو هویت باید فعال باشند');
            if($source->entity_type!=='unknown'&&$target->entity_type!=='unknown'&&$source->entity_type!==$target->entity_type)$this->invalid('source_id','نوع هویت‌ها سازگار نیست');
            $sourceRoles=DB::table('people')->where('party_id',$source->id)->get();$targetRoles=DB::table('people')->where('party_id',$target->id)->get();
             $resultType=$target->entity_type==='unknown'?$source->entity_type:$target->entity_type;
            if($resultType!=='unknown'&&DB::table('party_roles')->whereIn('code',$sourceRoles->merge($targetRoles)->where('assigned',1)->pluck('kind')->all())->whereNotIn('entity_scope',['both',$resultType])->exists())$this->invalid('target_id','نوع هویت نهایی با یکی از نقش‌ها سازگار نیست');
            if($sourceRoles->isEmpty())$this->invalid('source_id','هویت مبدأ فاقد نقش است');
            if($sourceRoles->pluck('kind')->intersect($targetRoles->pluck('kind'))->isNotEmpty())$this->invalid('source_id','نقش مشترک وجود دارد؛ ادغام خودکار مجاز نیست');
            foreach($sourceRoles as $role)if(DB::table('people')->where('kind',$role->kind)->where('name',$target->name)->where('id','!=',$role->id)->exists())$this->invalid('target_id','تعارض نام و نقش با هویت دیگری وجود دارد');
            DB::table('people')->where('party_id',$source->id)->update(['party_id'=>$target->id]);
            if($target->entity_type==='unknown'&&$source->entity_type!=='unknown')DB::table('parties')->where('id',$target->id)->update(['entity_type'=>$source->entity_type]);
            DB::table('parties')->where('id',$source->id)->update(['active'=>false,'merged_into_id'=>$target->id]);
            Catalog::syncParty($target->id);
            Audit::log('merge','parties',$target->id,['source'=>$source,'target'=>$target,'source_roles'=>$sourceRoles,'target_roles'=>$targetRoles],['source_id'=>$source->id,'target_id'=>$target->id]);
        });
        return redirect('/bases?group=parties')->with('ok','هویت‌ها ادغام شدند؛ شناسه‌های عملیاتی حفظ شدند');
    }
    public function delete(Request $r,string $group,int $id)
    {
        abort_unless($r->user()->planner(),403);abort_unless(isset(self::GROUPS[$group]),404);
        try { DB::transaction(function()use($group,$id){
            $before=DB::table($group)->where('id',$id)->lockForUpdate()->first();abort_unless($before,404);
            if(in_array($group,self::STATUS_GROUPS)&&array_key_exists($before->code,Catalog::SEMANTICS))$this->invalid('operation','وضعیت پایه قابل حذف نیست');
            if($group==='party_roles'&&in_array($before->code,['manager','manufacturer','supplier']))$this->invalid('operation','نقش پایه قابل حذف نیست');
            if($group==='parties'&&DB::table('people')->where('party_id',$id)->exists())$this->invalid('operation','هویت دارای نقش است؛ آن را غیرفعال کنید');
            if($group==='workflow_templates'){
                if(DB::table('devices')->where('workflow_template_id',$id)->exists())$this->invalid('operation','الگو به دستگاه تخصیص یافته است؛ آن را غیرفعال کنید');
                DB::table('stage_dependencies')->where('template_id',$id)->delete();DB::table('workflow_template_stages')->where('template_id',$id)->delete();
            }
            DB::table($group)->where('id',$id)->delete();Audit::log('delete',$group,$id,$before);
        }); } catch(\Illuminate\Database\QueryException $e){if((string)$e->getCode()==='23000')$this->invalid('operation','رکورد در اطلاعات دیگر استفاده شده است؛ به جای حذف آن را غیرفعال کنید');throw $e;}
        return redirect('/bases?group='.$group)->with('ok','رکورد حذف شد');
    }
}
