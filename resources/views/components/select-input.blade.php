@props(['options'])
<div class="input-group">
    <select  {!! $attributes->merge(['class' => 'form-control']) !!}>
        <option value="">Select Option</option>
        @foreach($options as $key=>$option)
            <option value="{{$key}}">{{$option}}</option>
        @endforeach
    </select>
</div>
