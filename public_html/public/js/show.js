/******/ (() => { // webpackBootstrap
var __webpack_exports__ = {};
/*!******************************!*\
  !*** ./resources/js/show.js ***!
  \******************************/
function _typeof(obj) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (obj) { return typeof obj; } : function (obj) { return obj && "function" == typeof Symbol && obj.constructor === Symbol && obj !== Symbol.prototype ? "symbol" : typeof obj; }, _typeof(obj); }

new Vue({
  el: '#app',
  data: {
    photosModal: new bootstrap.Modal(document.getElementById('photosModal')),
    photos: [],
    customerReturn: [],
    customerOrder: 'N/A',
    returnNumber: 'N/A',
    currentPartNumber: '',
    table: null,
    isLoading: false,
    numericValue: '',
    test: 1
  },
  methods: {
    filterNumeric: function filterNumeric(event) {
      var value = event.target.value; // Allow only digits and a single dot, remove negative sign

      value = value.replace(/[^0-9.]/g, ''); // Ensure only one dot is present in the value

      var parts = value.split('.');

      if (parts.length > 2) {
        parts.splice(1, parts.length - 2); // Keep only the first dot
      }

      this.numericValue = parts.join('.');
    },
    getPhotos: function getPhotos(partnumber_id, partnumber) {
      var instance = this;
      this.currentPartNumber = partnumber;
      this.photos = [];
      document.getElementById('bntHiddenModal').click();
      axios({
        method: 'get',
        url: '/api/photos',
        params: {
          partNumber_id: partnumber_id
        }
      }).then(function (response) {
        instance.photos = response.data.photos;
      })["catch"](function (error) {
        return sweetAlertAutoClose('error', "no photos to show");
      });
    },
    getCustomerReturn: function getCustomerReturn(e) {
      var firstLoad = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : false;

      if (order_number.value.trim().length <= 0) {
        if (!firstLoad) alert("Please enter order number");
        return;
      }

      var instance = this;
      axios({
        method: 'get',
        url: '/customer-return/sales-order',
        params: {
          order_number: order_number.value.trim()
        }
      }).then(function (response) {
        if (_typeof(response.data) == "object") {
          instance.customerReturn = response.data;
          instance.customerOrder = response.data['order'][0]['customerorder_number'];
          instance.returnNumber = response.data['order'][0]['number'];
        }

        instance.initializeTabulator(_typeof(response.data) == "object" ? instance.customerReturn['order'][0]['orderLines']['orderLine'] : []);
      })["catch"](function (error) {
        console.log(error.data);
      });
    },
    submitData: function submitData() {
      var _this$table$getData, _this$table;

      var fields = ['order_number', 'amount_refunded', 'deposco_return_status'];
      var flag = true;

      for (var _i = 0, _fields = fields; _i < _fields.length; _i++) {
        var element = _fields[_i];
        if (document.getElementById(element).value == "") flag = false;
      }

      var parameters = {
        orderlines: (_this$table$getData = (_this$table = this.table) === null || _this$table === void 0 ? void 0 : _this$table.getData()) !== null && _this$table$getData !== void 0 ? _this$table$getData : []
      };

      if (!flag || parameters.orderlines.length == 0) {
        alert('Empty fields or not customer return, please check');
        return;
      }

      this.isLoading = true;
      var instance = this;

      for (var _i2 = 0, _fields2 = fields; _i2 < _fields2.length; _i2++) {
        var _element = _fields2[_i2];
        parameters[_element] = document.getElementById(_element).value;
      }

      parameters.id = this.customerReturn['order'][0]['id'];
      parameters.number = this.customerReturn['order'][0]['number'];
      parameters.status = this.customerReturn['order'][0]['status'];
      parameters.amount_refunded = amount_refunded.value;
      parameters.deposco_return_status = deposco_return_status.value;
      var path = window.location.pathname;
      var segments = path.split('/');
      var returnId = segments[segments.length - 1];
      axios({
        method: 'put',
        url: '/returns/' + returnId,
        data: parameters
      }).then(function (response) {
        var res = response.data;

        if (res.success) {
          sweetAlertAutoClose('success', 'Record successfully updateddddddd');
          instance.getCustomerReturn();
        } else {
          var detailedErrors = res.errors.map(function (e) {
            return "Entity: ".concat(e.entity || 'N/A', " - Error: ").concat(e.error);
          }).join('\n');
          Swal.fire({
            title: 'Some items failed',
            html: detailedErrors.replace(/\n/g, '<br>'),
            // para saltos de línea
            icon: 'error',
            confirmButtonText: 'OK',
            allowOutsideClick: false,
            allowEscapeKey: false
          });
        }

        instance.isLoading = false;
      })["catch"](function (error) {
        // Este bloque solo entra en errores de red o status >= 400
        sweetAlertAutoClose('error', 'Something went wrong, please contact IT.');
        console.error(error);
      });
      /*   axios({
            method: 'put',
            url: '/returns/' + returnId,
            data: parameters
        })
            .then(function (response) {
                if (response.status == 200) {
                    sweetAlertAutoClose('success', 'Record successfully updated')
                    instance.getCustomerReturn()
                    instance.isLoading = false
                }
            }).catch(error => {
                sweetAlertAutoClose('error', "something went wrong, please contact IT")
                console.error(error)
            }); */
    },
    initializeTabulator: function initializeTabulator(data) {
      this.table = new Tabulator("#customer-return", {
        height: 250,
        placeholder: "No Data Available",
        data: data,
        layout: "fitColumns",
        columns: [{
          title: "Line Number",
          field: "lineNumber"
        }, {
          title: "Item-Number",
          field: "itemNumber"
        }, {
          title: "Order Line Status",
          field: "lineStatus"
        }, {
          title: "Order Pack Quantity",
          field: "orderPackQuantity"
        }, {
          title: "Received Pack Quantity",
          field: "receivedPackQuantity"
        }, {
          title: "Qty to Receive",
          field: "qty",
          editor: dateEditor,
          validator: "integer",
          editable: editCheck
        }, {
          title: "Recevining location",
          editable: editCheck,
          field: "location",
          editor: "select",
          editorParams: {
            values: ["Receiving", "Bad Return", "Good Return"]
          }
        }]
      });
    }
  },
  mounted: function mounted() {
    this.getCustomerReturn(null, true);
  }
});

var editCheck = function editCheck(cell) {
  var data = cell.getRow().getData();
  return data.lineStatus != 'Received';
};

var dateEditor = function dateEditor(cell, onRendered, success, cancel, editorParams) {
  var _cell$getValue;

  var editor = document.createElement("input");
  editor.setAttribute("type", "text");
  editor.style.padding = "3px";
  editor.style.width = "100%";
  editor.style.boxSizing = "border-box";
  editor.value = (_cell$getValue = cell.getValue()) !== null && _cell$getValue !== void 0 ? _cell$getValue : 0;
  onRendered(function () {
    editor.focus();
    editor.style.css = "100%";
  });

  function validateValue(value) {
    var numericValue = parseFloat(value);
    var row = cell.getRow();
    var maxValue = row.getCell("orderPackQuantity").getValue() - row.getCell("receivedPackQuantity").getValue();

    if (numericValue < (editorParams.min || 0)) {
      return editorParams.min || 0;
    } else if (numericValue > maxValue) {
      return maxValue;
    }

    return numericValue;
  }

  function successFunc() {
    var validatedValue = validateValue(editor.value);
    success(validatedValue);
  }

  editor.addEventListener("change", successFunc);
  editor.addEventListener("blur", successFunc);
  return editor;
};
/******/ })()
;