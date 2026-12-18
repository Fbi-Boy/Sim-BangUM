@if(session('success'))<div class="alert alert-success" style="margin-bottom:16px;" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-error" style="margin-bottom:16px;" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-error" style="margin-bottom:16px;" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
