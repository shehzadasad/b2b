<script type="text/javascript">
    document.addEventListener('livewire:initialized', () => {
        Livewire.on('alert_pop', (parms) => {


            const notyf = new Notyf({
                duration: 5000,
                position: {
                    x: 'right',
                    y: 'top',
                },
                types: [
                    {
                        type: 'error',
                        background: '#FA5252',
                        icon: {
                            className: 'fas fa-times',
                            tagName: 'span',
                            color: '#fff'
                        },
                        dismissible: false
                    }
                ]
            });
            notyf.open({
                type: parms[0],
                message: parms[1]
            });
        });
    });
</script>
