@php($isNew=!$item)
@php($codeGroup=in_array($group,['party_roles','device_statuses','stage_statuses']))
@php($statusGroup=in_array($group,['device_statuses','stage_statuses']))
@php($fixedStatus=$statusGroup&&$item&&array_key_exists($item->code,\App\Services\Catalog::SEMANTICS))
<div class="grid {{$group==='parties'?'base-compact':'form-grid'}}">
<label>نام<input name="name" required maxlength="{{in_array($group,['work_types','operation_types'])?100:(in_array($group,['customers','parties'])?255:150)}}" value="{{$item->name??''}}"></label>
<label>وضعیت فعالیت<select name="active"><option value="1" @selected(!$item||$item->active)>فعال</option>@unless($fixedStatus)<option value="0" @selected($item&&!$item->active)>غیرفعال</option>@endunless</select></label>
@if($codeGroup)
<label>کد ثابت @if($isNew)<input name="code" dir="ltr" required pattern="[a-z][a-z0-9_]{0,49}" maxlength="50" placeholder="example_code">@else<input readonly dir="ltr" value="{{$item->code}}">@endif</label>
@endif
@if($group==='party_roles')<label>نوع هویت مجاز<select name="entity_scope">@foreach(['both'=>'حقیقی و حقوقی','individual'=>'فقط حقیقی','company'=>'فقط حقوقی'] as $k=>$label)<option value="{{$k}}" @selected(($item->entity_scope??'both')===$k)>{{$label}}</option>@endforeach</select></label>@endif
@if($statusGroup)
<label>ماهیت سیستمی @if($isNew)<select name="semantic" required>@foreach(\App\Services\Catalog::SEMANTICS as $code=>$label)<option value="{{$code}}">{{$label}}</option>@endforeach</select>@else<input readonly value="{{\App\Services\Catalog::SEMANTICS[$item->semantic]??$item->semantic}}">@endif</label>
@endif
@if($group==='priorities')
<label>مقدار عددی ثابت @if($isNew)<input type="number" name="priority_value" min="0" max="100" required>@else<input readonly value="{{$item->priority_value}}">@endif</label>
<label>ترتیب اهمیت (عدد کمتر، بالاتر در فهرست)<input type="number" name="sort_rank" min="0" max="9999" required value="{{$item->sort_rank??100}}"></label>
@endif
@if($statusGroup||$group==='priorities')<label>رنگ<input type="color" name="color" value="{{$item->color??'#64748b'}}" required></label>@endif
@if($group==='parties')
<label>نوع هویت<select name="entity_type" data-entity-type>@foreach(['unknown'=>'نامشخص','individual'=>'شخص حقیقی','company'=>'شخص حقوقی'] as $k=>$label)<option value="{{$k}}" @selected(($item->entity_type??'unknown')===$k)>{{$label}}</option>@endforeach</select></label>
<div class="base-actions" style="grid-column:1/-1"><fieldset class="role-list"><legend>نقش‌های عملیاتی (حداقل یک نقش)</legend>
@foreach($roles as $role)
@php($selected=$item&&collect($assignments->get($item->id,[]))->contains(fn($p)=>$p->kind===$role->code&&$p->assigned))
<label class="check-label"><input type="checkbox" name="roles[]" value="{{$role->code}}" data-role-scope="{{$role->entity_scope}}" data-role-inactive="{{$role->active?0:1}}" @checked($selected) @disabled(!$role->active&&!$selected)> {{$role->name}} @if($role->entity_scope!=='both')({{$role->entity_scope==='individual'?'فقط حقیقی':'فقط حقوقی'}})@endif @if(!$role->active)(غیرفعال)@endif</label>
@endforeach</fieldset>@if($isNew)<button>ثبت</button>@endif</div>
@endif
@if($group==='production_stages')
<label>ترتیب پیش‌فرض<input type="number" name="position" min="1" max="999" required value="{{$item->position??($stages->max('position')??0)+1}}"></label>
<label>واحد مسئول پیش‌فرض<select name="department_id"><option value="">بدون واحد</option>@foreach($departments->filter(fn($d)=>$d->active||$d->id==($item->department_id??null)) as $d)<option value="{{$d->id}}" @selected(($item->department_id??null)==$d->id)>{{$d->name}}</option>@endforeach</select></label>
<label>توضیحات<textarea name="description" maxlength="5000">{{$item->description??''}}</textarea></label>
@endif
@if($group==='workflow_templates')
@if($isNew)
<label>نوع کار مرتبط<select name="work_type_id"><option value="">همه انواع کار</option>@foreach($workTypes->where('active',1) as $w)<option value="{{$w->id}}">{{$w->name}}</option>@endforeach</select></label>
<label>نوع دستگاه مرتبط<select name="device_type_id"><option value="">همه انواع دستگاه</option>@foreach($deviceTypes->where('active',1) as $d)<option value="{{$d->id}}">{{$d->name}}</option>@endforeach</select></label>
@else
<label>نوع کار<input readonly value="{{$workTypes->firstWhere('id',$item->work_type_id)?->name??'همه'}}"></label>
<label>نوع دستگاه<input readonly value="{{$deviceTypes->firstWhere('id',$item->device_type_id)?->name??'همه'}}"></label>
@endif
@endif
</div>
@if($fixedStatus)<p class="muted">این وضعیت پایه است. عنوان و رنگ قابل تغییرند، اما کد و ماهیت ثابت می‌مانند.</p>@endif
@if($group==='workflow_templates')
@if($isNew)
<h4>مراحل الگو</h4><p>مراحل دلخواه را انتخاب کنید. ترتیب در الگو باید یکتا باشد. وزن‌ها نسبی هستند؛ مرحله الزامی باید پیش از تکمیل دستگاه پایان یابد. هر پیش‌نیاز باید از مراحل انتخاب‌شده و دارای ترتیب کمتر باشد.</p>
<div class="workflow-builder">@foreach($stages->where('active',1)->values() as $i=>$s)
<section class="workflow-step" data-workflow-step>
<label class="check-label"><input type="checkbox" data-step-toggle> <strong>{{$s->name}}</strong></label>
<fieldset disabled class="step-options"><legend>تنظیمات مرحله</legend>
<input type="hidden" name="stages[{{$i}}][id]" value="{{$s->id}}">
<div class="grid">
<label>ترتیب<input type="number" name="stages[{{$i}}][position]" value="{{$i+1}}" min="1" max="999" required></label>
<label>وزن نسبی<input type="number" name="stages[{{$i}}][weight]" value="1" min="1" max="100" required></label>
<label>واحد مسئول<select name="stages[{{$i}}][department_id]"><option value="">پیش‌فرض مرحله</option>@foreach($departments->where('active',1) as $d)<option value="{{$d->id}}">{{$d->name}}</option>@endforeach</select></label>
<label>پیش‌نیازها (اختیاری)<select name="stages[{{$i}}][dependencies][]" multiple size="3">@foreach($stages->where('active',1)->where('id','!=',$s->id) as $dep)<option value="{{$dep->id}}">{{$dep->name}}</option>@endforeach</select></label>
</div><label class="check-label"><input type="checkbox" name="stages[{{$i}}][required]" value="1" checked> الزامی برای تکمیل دستگاه</label>
</fieldset></section>
@endforeach</div>
@else
<p>ساختار الگو بعد از تعریف ثابت است. برای تغییر مراحل، ترتیب، وزن یا پیش‌نیازها، الگوی جدیدی بسازید و الگوی قدیمی را در صورت نیاز غیرفعال کنید.</p>
<div class="table"><table><thead><tr><th>ترتیب</th><th>مرحله</th><th>وزن</th><th>الزامی</th><th>واحد</th><th>پیش‌نیازها</th></tr></thead><tbody>
@foreach($steps->get($item->id,[]) as $step)<tr><td>{{$step->position}}</td><td>{{$stages->firstWhere('id',$step->stage_id)?->name}}</td><td>{{$step->weight}}</td><td>{{$step->required?'بله':'خیر'}}</td><td>{{$departments->firstWhere('id',$step->department_id)?->name??'—'}}</td><td>{{collect($dependencies->get($item->id,[]))->where('stage_id',$step->stage_id)->map(fn($dep)=>$stages->firstWhere('id',$dep->depends_on_stage_id)?->name)->implode('، ')?:'—'}}</td></tr>@endforeach
</tbody></table></div>
@endif
@endif
