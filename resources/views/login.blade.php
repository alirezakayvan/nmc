@extends('layout')
@section('content')
<section class="login-card panel">
  <div class="login-mark">NMC</div><h1>ورود به سامانه</h1><p class="muted">مدیریت پروژه و کنترل تولید</p>
  <form method="post" action="/login">@csrf
    <label>ایمیل<input type="email" name="email" value="{{old('email')}}" required autocomplete="username" dir="ltr" autofocus></label>
    <label>رمز عبور<input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
    <button class="login-submit">ورود به سامانه</button>
  </form><small class="muted">دسترسی ویژه کاربران مجاز شرکت</small>
</section>
@endsection
