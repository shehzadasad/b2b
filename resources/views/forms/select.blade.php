<div class="form-group">
    @if(!isset($hide_label))
    <label for="{{ $id }}">{!! $label !!}</label>
    @endif
    <select wire:model="{{ $name }}" name="{{$name}}" value="{{ $value  }}" class="form-select" id="{{ $id }}" type="{{$type??'text'}}" @if($required) required @endif>
        <option value="" disabled selected>{!! $placeholder !!}</option>
        @foreach($options as $key=>$option)
            <option {{($value!=null && $value==$key)?'selected':''}} value="{{$key}}">{{ ucfirst(strtolower($option)) }}</option>
        @endforeach
    </select>
</div>

@error($name)<div class="invalid-feedback">{{ $message }}</div> @enderror
