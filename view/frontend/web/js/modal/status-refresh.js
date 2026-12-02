define([
  'jquery',
  'mage/storage',
  'Twint_Magento/js/utils/storage',
  'Magento_Customer/js/customer-data',
  'Twint_Magento/js/modal/interval'
], function ($, storage,timeoutStorage, customerData, clock) {
  class StatusRefresher {
    constructor() {
      this.$ = $;
      this.storage = storage;

      this.count = 0;
      this.stopped = false;
      this.finished = false;
    }

    restart(){
      this.finished = false;
      this.stopped = false;
    }

    start(){
      this.restart();
      clock.begin();
    }

    setOnSuccess(onSuccess) {
      this.redirectAction = onSuccess;
    }

    setId(value) {
      this.id = value;
    }

    check(oneTime = false) {
      if (this.stopped && !oneTime)
        return;

      const self = this;
      this.count++;
      let serviceUrl = window.checkoutConfig.payment.twint.getPairingStatusUrl + '?id=' + this.id;

      const onResponse = function (response) {
        if (response.finish === true) {
          return response.paid ? self.onPaid() : self.onCancelled();
        }
        return !oneTime && self.onProcessing();
      };

      return timeoutStorage.get(serviceUrl).done(onResponse).fail(function(jqXHR, textStatus) {
        if (textStatus === 'timeout') {
          self.check(oneTime);
        } else if (jqXHR.responseJSON) {
          // The controller answers 4xx with the same JSON body (e.g. "Pairing not found")
          onResponse(jqXHR.responseJSON);
        } else {
          console.error('Request failed: ' + textStatus);
          // Handle other errors
        }
      });
    }

    cancelPayment(){
      const self = this;
      let serviceUrl = window.checkoutConfig.payment.twint.getCancelPaymentUrl + '?id=' + this.id;

      const onResponse = function (response) {
        if (response.success !== true) {
          self.check(true);
        }
        location.reload();
      };

      return this.storage.get(serviceUrl).done(onResponse).fail(function (jqXHR) {
        // The controller answers 4xx with the same JSON body (e.g. "Pairing not found")
        if (jqXHR.responseJSON) {
          onResponse(jqXHR.responseJSON);
        }
      });
    }

    onPaid() {
      this.finished = true;
      this.redirectAction.execute();
    }

    onProcessing() {
      this.finished = false;
      let interval = clock.interval();

      if (interval > 0) {
        setTimeout(this.check.bind(this), interval);
      }
    }

    setModal(modal) {
      this.modal = modal;
    }

    onCancelled() {
      this.finished = true;
      this.modal.close();

      window.location.reload();
    }

    stop() {
      this.stopped = true;

      if(!this.finished) {
        this.cancelPayment();
      }
    }
  }


  return StatusRefresher;
});
