@php($replacement=\App\Http\Controllers\HelpMediaController::existing($imageKey))
<figure class="help-image-frame">
<a class="help-image-link" href="{{$replacement?route('help.image',['key'=>$imageKey,'v'=>filemtime($replacement)]):$fallback}}" target="_blank" rel="noopener"><img src="{{$replacement?route('help.image',['key'=>$imageKey,'v'=>filemtime($replacement)]):$fallback}}" alt="{{$imageTitle}}" loading="lazy"></a>
<figcaption>{{$replacement?'تصویر بارگذاری‌شده توسط مدیر':$caption}}</figcaption>
@if(auth()->user()->admin())<form class="help-image-upload" method="post" action="{{route('help.image.update',['key'=>$imageKey])}}" enctype="multipart/form-data">@csrf<label class="help-upload-label">جایگزینی تصویر<input type="file" name="image" accept="image/png,image/jpeg,image/webp" required></label><button class="secondary" type="submit">بروزرسانی</button></form><small class="muted">PNG، JPEG یا WebP؛ حداکثر ۵ مگابایت.</small>@endif
</figure>
