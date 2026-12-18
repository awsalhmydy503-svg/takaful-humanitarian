<datalist id="governorates">@foreach(config('geography.govs',[]) as $g)<option value="{{$g}}"></option>@endforeach</datalist>
<datalist id="taiz-districts">@foreach(config('geography.taiz_districts',[]) as $d)<option value="{{$d}}"></option>@endforeach</datalist>
