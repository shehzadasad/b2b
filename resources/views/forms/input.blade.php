<div class="form-group">
    @if(!isset($hide_label))
        <label for="{{ $id }}" class="form-label">{!! $label !!}</label>
    @endif

    @if(isset($currency))
        <div class="input-group">
            <span class="input-group-text">
                $
          </span>
            @endif
            <input wire:model="{{ $name }}" {{implode(' ',$attributes)}} name="{{$name}}" value="{{ $value  }}"
                   class="form-control @error($name) is-invalid @enderror {{isset($currency)?'formatted-number':''}}"
                   id="{{ $id }}" type="{{$type??'text'}}" placeholder="{!! strip_tags($placeholder)  !!}"
                   @if($required) required @endif>

            @if(isset($currency))
        </div>
    @endif
</div>

@error($name)
<div class="invalid-feedback mt-1">
    <div class="d-flex justify-content-between">
        <p class="error-message">{{ $message }}</p>
        @if($name=="email" && $errors->first($name)=="The email has already been taken." )
            <a href="{{route('login')}}" class="sign-in-text mb-0 underline">Go to sign in</a>
        @endif
    </div>
</div>
@enderror

