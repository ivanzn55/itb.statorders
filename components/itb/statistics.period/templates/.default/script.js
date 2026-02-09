BX.ready(function(){

    $(document).on('click', '.js-period-form__send', function(e){

        e.preventDefault();
        const btn = $(this);
        const formOb = this.closest('form');
        const params = new FormData(formOb);
        const container = $(this).closest('.js-period-form');

        const day = container.find('.js-day-period');
        const buyed = container.find('.js-buyed-period');
        const store = container.find('.js-store-period');

        if(btn.hasClass('loading')){
            alert('Идет обновление');
            return false;
        }

        btn.html('Обновляю...').addClass('loading');

        BX.ajax.runComponentAction("itb:statistics.period", "sendForm", {
            mode: "class",
            data: params
        }).then(function (response) {

            if(response['data']['success']){

                if(day.length > 0){
                    day.html(response['data']['result']['PERIOD']);
                }

                if(buyed.length > 0){
                    buyed.html(response['data']['result']['SUM']);
                }

                if(store.length > 0){
                    store.html(response['data']['result']['QUANTITY_STORE']);
                }

            }else{
                alert(response['data']['error']);
            }

            btn.html('Обновить').removeClass('loading');

        });

    });



});