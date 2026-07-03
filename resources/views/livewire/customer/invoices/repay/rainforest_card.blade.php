<?php
use Livewire\Volt\Component;
new class extends Component {
    public $session_id, $payin_conf_id;

    public function mount($session_id, $payin_conf_id)
    {
        $this->session_id = $session_id;
        $this->payin_conf_id = $payin_conf_id;
    }
};
?>
<div class="w-100">
    <rainforest-payment
        session-key="{{$session_id}}"
        payin-config-id="{{$payin_conf_id}}"
        allowed-methods='CARD'>
    </rainforest-payment>
</div>
