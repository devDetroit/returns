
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
        filterNumeric(event) {
            let value = event.target.value;
            // Allow only digits and a single dot, remove negative sign
            value = value.replace(/[^0-9.]/g, '');

            // Ensure only one dot is present in the value
            const parts = value.split('.');
            if (parts.length > 2) {
                parts.splice(1, parts.length - 2);  // Keep only the first dot
            }

            this.numericValue = parts.join('.');
        },
        getPhotos(partnumber_id, partnumber) {

            let instance = this;
            this.currentPartNumber = partnumber;
            this.photos = [];
            document.getElementById('bntHiddenModal').click();
            axios({
                method: 'get',
                url: '/api/photos',
                params: {
                    partNumber_id: partnumber_id
                }
            })
                .then(function (response) {
                    instance.photos = response.data.photos;
                }).catch(error => sweetAlertAutoClose('error', "no photos to show"));
        },

        getCustomerReturn(e, firstLoad = false) {

            if (order_number.value.trim().length <= 0) {
                if (!firstLoad)
                    alert("Please enter order number")
                return
            }
            let instance = this
            axios({
                method: 'get',
                url: '/customer-return/sales-order',
                params: {
                    order_number: order_number.value.trim()
                }
            })
                .then(function (response) {

                    if (typeof response.data == "object") {
                        instance.customerReturn = response.data
                        instance.customerOrder = response.data['order'][0]['customerorder_number']
                        instance.returnNumber = response.data['order'][0]['number']
                    }

                    instance.initializeTabulator(typeof response.data == "object" ? instance.customerReturn['order'][0]['orderLines']['orderLine'] : [])
                }).catch(error => {
                    console.log(error.data);
                });


        },
        submitData() {
            var fields = ['order_number', 'amount_refunded', 'deposco_return_status']
            var flag = true
            for (const element of fields) {
                if (document.getElementById(element).value == "")
                    flag = false
            }
            var parameters = {
                orderlines: this.table?.getData() ?? [],
            }

            if (!flag || parameters.orderlines.length == 0) {
                alert('Empty fields or not customer return, please check')
                return
            }
            this.isLoading = true

            var instance = this
            for (const element of fields) {
                parameters[element] = document.getElementById(element).value
            }

            parameters.id = this.customerReturn['order'][0]['id']
            parameters.number = this.customerReturn['order'][0]['number']
            parameters.status = this.customerReturn['order'][0]['status']
            parameters.amount_refunded = amount_refunded.value
            parameters.deposco_return_status = deposco_return_status.value

            const path = window.location.pathname;
            const segments = path.split('/');
            const returnId = segments[segments.length - 1];

            axios({
                method: 'put',
                url: '/returns/' + returnId,
                data: parameters
            })
                .then(function (response) {
                    const res = response.data

                    if (res.success) {
                        sweetAlertAutoClose('success', 'Record successfully updateddddddd')
                        instance.getCustomerReturn()
                    } else {
                        const detailedErrors = res.errors.map(e => {
                            return `Entity: ${e.entity || 'N/A'} - Error: ${e.error}`
                        }).join('\n');

                        Swal.fire({
                            title: 'Some items failed',
                            html: detailedErrors.replace(/\n/g, '<br>'), // para saltos de línea
                            icon: 'error',
                            confirmButtonText: 'OK',
                            allowOutsideClick: false,
                            allowEscapeKey: false
                        });
                    }

                    instance.isLoading = false
                })
                .catch(error => {
                    // Este bloque solo entra en errores de red o status >= 400
                    sweetAlertAutoClose('error', 'Something went wrong, please contact IT.')
                    console.error(error)
                })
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
        initializeTabulator(data) {
            this.table = new Tabulator("#customer-return", {
                height: 250,
                placeholder: "No Data Available",
                data: data,
                layout: "fitColumns",
                columns: [
                    {
                        title: "Line Number",
                        field: "lineNumber",
                    },
                    {
                        title: "Item-Number",
                        field: "itemNumber",
                    },
                    {
                        title: "Order Line Status",
                        field: "lineStatus",
                    },
                    {
                        title: "Order Pack Quantity",
                        field: "orderPackQuantity",
                    },
                    {
                        title: "Received Pack Quantity",
                        field: "receivedPackQuantity",
                    },
                    {
                        title: "Qty to Receive",
                        field: "qty",
                        editor: dateEditor,
                        validator: "integer",
                        editable: editCheck
                    },
                    {
                        title: "Recevining location", editable: editCheck, field: "location", editor: "select", editorParams: {
                            values: ["Receiving", "Bad Return", "Good Return"]
                        }
                    }

                ],
            });
        },
    },
    mounted() {
        this.getCustomerReturn(null, true)
    }
})

var editCheck = function (cell) {
    var data = cell.getRow().getData();
    return data.lineStatus != 'Received';
}

var dateEditor = function (cell, onRendered, success, cancel, editorParams) {
    var editor = document.createElement("input");
    editor.setAttribute("type", "text");

    editor.style.padding = "3px";
    editor.style.width = "100%";
    editor.style.boxSizing = "border-box";

    editor.value = cell.getValue() ?? 0;

    onRendered(function () {
        editor.focus();
        editor.style.css = "100%";
    });

    function validateValue(value) {
        let numericValue = parseFloat(value);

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
        let validatedValue = validateValue(editor.value);
        success(validatedValue);
    }

    editor.addEventListener("change", successFunc);
    editor.addEventListener("blur", successFunc);

    return editor;
};
