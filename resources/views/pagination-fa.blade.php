@php($fa=fn($n)=>str_replace(str_split('0123456789'),['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],(string)$n))
<nav class="pager-fa" aria-label="صفحه‌بندی">
 <span class="pager-count">{{$fa($paginator->firstItem()??0)}} تا {{$fa($paginator->lastItem()??0)}} از {{$fa($paginator->total())}} رکورد</span>
 <div class="pager-links">
 @if($paginator->onFirstPage())<span class="pager-disabled">قبلی</span>@else<a href="{{$paginator->previousPageUrl()}}" rel="prev">قبلی</a>@endif
 @php($pages=collect([1,$paginator->lastPage()])->merge(range(max(1,min($paginator->lastPage(),$paginator->currentPage())-1),min($paginator->lastPage(),$paginator->currentPage()+1)))->unique()->sort()->values())
 @foreach($pages as $i=>$page)@if($i&&$page-$pages[$i-1]>1)<span>…</span>@endif
 @if($page===$paginator->currentPage())<span aria-current="page">{{$fa($page)}}</span>@else<a href="{{$paginator->url($page)}}">{{$fa($page)}}</a>@endif @endforeach
 @if($paginator->hasMorePages())<a href="{{$paginator->nextPageUrl()}}" rel="next">بعدی</a>@else<span class="pager-disabled">بعدی</span>@endif
 </div>
 <span class="pager-count">صفحه {{$fa($paginator->currentPage())}} از {{$fa($paginator->lastPage())}}</span>
</nav>