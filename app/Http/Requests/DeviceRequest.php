<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use App\Services\Catalog;
use App\Services\Dates;
use App\Models\Device;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class DeviceRequest extends FormRequest
{
    public function authorize():bool{return $this->user()->planner();}
    protected function prepareForValidation():void
    {
        foreach(['engineering_on','production_on','nmc_due_on','completed_on'] as $k)
            if($this->filled($k))$this->merge([$k=>Dates::parse($this->input($k))??'invalid']);
    }
    public function rules():array
    {
        $previous=$this->route('id')?Device::findOrFail($this->route('id')):null;
         $oldSuppliers=$previous?DB::table('device_suppliers')->where('device_id',$previous->id)->pluck('supplier_id')->all():[];
        return [
            'archive_after_save'=>['sometimes','boolean',function($attribute,$value,$fail){if($value&&(!$this->route('id')||Catalog::semantic('device',(string)$this->input('status'))!=='completed'))$fail('بایگانی فقط هنگام ویرایش دستگاه تکمیل‌شده مجاز است');}],
            'supplier_selection_present'=>'sometimes|boolean',
            'supplier_ids'=>'nullable|array',
            'supplier_ids.*'=>['required','integer','distinct',Rule::exists('people','id')->where('kind','supplier')->where(fn($q)=>$q->where(fn($b)=>$b->where('active',1)->orWhereIn('id',$oldSuppliers)))],
            'workflow_template_id'=>$previous?'prohibited':['nullable',Catalog::activeRule('workflow_templates')],
            'device_type_id'=>['nullable',Catalog::activeRule('device_types','id',$previous?->device_type_id)],
            'contract_id'=>'required|exists:contracts,id','name'=>'required|string|max:255',
            'manager_id'=>['nullable',Catalog::roleRule('manager',$previous?->manager_id)],
            'manufacturer_id'=>['nullable',Catalog::roleRule('manufacturer',$previous?->manufacturer_id)],
            'engineering_on'=>'nullable|date_format:Y-m-d','production_on'=>'nullable|date_format:Y-m-d',
            'nmc_due_on'=>'nullable|date_format:Y-m-d','completed_on'=>'nullable|date_format:Y-m-d',
            'priority'=>['nullable','integer',Catalog::activeRule('priorities','priority_value',$previous?->priority)],
            'status'=>['required','string','max:50',Catalog::activeRule('device_statuses','code',$previous?->status)],
            'notes'=>'nullable|string|max:10000',
        ];
    }
}
