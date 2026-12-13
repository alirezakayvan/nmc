@extends('layout')
@section('content')
<h1>مرکز مدیریت اطلاعات پایه</h1>
<p class="muted">اطلاعات مرجع به صورت مستقل تعریف می‌شوند. غیرفعال‌سازی مانع تخصیص جدید می‌شود؛ سوابق قبلی حذف نخواهند شد.</p>
<nav class="panel base-tabs" aria-label="گروه‌های اطلاعات پایه">@foreach($groups as $key=>$label)<a class="base-tab {{$group===$key?'selected':''}}" href="/bases?group={{$key}}" @if($group===$key) aria-current="page" @endif>{{$label}}</a>@endforeach</nav>
<section class="panel base-workspace"><div class="actions base-heading"><h2>{{$groups[$group]}}</h2><span class="muted base-count">{{$rows->count()}} رکورد</span><button type="button" data-dialog-open="base-create-dialog">+ تعریف جدید</button></div>
<dialog class="modal-shell base-create base-modal" id="base-create-dialog" aria-labelledby="base-create-title"><div class="modal-top"><h2 id="base-create-title">تعریف جدید: {{$groups[$group]}}</h2><button class="secondary" type="button" data-dialog-close>بستن ×</button></div><form method="post" action="/bases/{{$group}}" data-confirm="رکورد جدید ثبت شود؟">@csrf

@include('base-fields',['item'=>null])
@if($group!=='parties')<button>ثبت</button>@endif</form></dialog>
@if($group==='parties'&&$rows->where('active',1)->count()>1)
<details class="panel"><summary>ادغام دو هویت تکراری (اختیاری)</summary>
<p>فقط زمانی استفاده کنید که از یکسان بودن دو شخص یا شرکت مطمئن هستید. نقش‌های مشترک یا هویت‌های ناسازگار قابل ادغام نیستند. شناسه نقش‌ها و روابط دستگاه‌ها حفظ می‌شوند.</p>
<form method="post" action="/bases/merge" data-confirm="از یکسان بودن هویت‌ها اطمینان دارید؟ هویت مبدأ غیرفعال خواهد شد.">@csrf<div class="grid">
<label>هویت مبدأ<select name="source_id" required><option value="">انتخاب کنید</option>@foreach($rows->where('active',1) as $p)<option value="{{$p->id}}">#{{$p->id}} {{$p->name}}</option>@endforeach</select></label>
<label>هویت مقصد (نام نهایی)<select name="target_id" required><option value="">انتخاب کنید</option>@foreach($rows->where('active',1) as $p)<option value="{{$p->id}}">#{{$p->id}} {{$p->name}}</option>@endforeach</select></label>
</div><button>ادغام هویت‌ها</button></form></details>
@endif
<div class="record-grid">@forelse($rows as $item)
<details class="panel base-record"><summary>
<span>{{$item->name}} <small>#{{$item->id}}</small></span>
@if(isset($item->code))<small dir="ltr">{{$item->code}}</small>@endif
@if($group==='priorities')<small>کد {{$item->priority_value}} | ترتیب {{$item->sort_rank}}</small>@endif
@if($group==='production_stages')<small>ترتیب {{$item->position}}</small>@endif
@if($group==='parties')<small>{{collect($assignments->get($item->id,[]))->where('assigned',1)->map(fn($p)=>$roles->firstWhere('code',$p->kind)?->name??$p->kind)->implode('، ') ?: 'بدون نقش'}}</small>@endif
<span class="record-state {{$item->active?'enabled':'disabled'}}">{{$item->active?'فعال':'غیرفعال'}}</span>
</summary>
@if($group==='parties'&&$item->merged_into_id)<p>این هویت در رکورد #{{$item->merged_into_id}} ادغام شده است.</p>@else<div class="base-edit"><h3>ویرایش اطلاعات</h3><form id="base-edit-{{$item->id}}" method="post" action="/bases/{{$group}}/{{$item->id}}" data-confirm="تغییرات ذخیره شود؟">@csrf
@include('base-fields',['item'=>$item])
<div class="actions base-edit-footer"><button type="submit">ذخیره تغییرات</button><button type="submit" form="base-delete-{{$item->id}}" class="danger">حذف</button></div></form><form id="base-delete-{{$item->id}}" method="post" action="/bases/{{$group}}/{{$item->id}}/delete" data-confirm="رکورد بدون وابستگی حذف شود؟">@csrf</form></div>@endif</details>
@empty<p class="panel">هنوز رکوردی تعریف نشده است.</p>@endforelse</div></section>
@endsection
