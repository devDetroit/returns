const isValidateResponse = (response) => {
    switch (typeof response) {
        case 'string': {
            return response.trim() !== ""
        }
        default:
            throw Error('tipo de respuesta no identificado')
    }
}

const fetchData = async function (url, params) {
    try {
        const response = await axios.get(url, {
            params: params
        })
        if (response.status == 200)
            return response.data
    }
    catch (error) {
        sweetAlertAutoClose('error', "Error fetching ")
        return []
    }
}

new Vue({
    el: '#app',
    data: {
        isLoading: false,
        customerOrder: '',
        customerReturn: '',
        salesOrder: null,
        shipmentLines: [],
        myModal: null,
        table: null,
        lines: [],
        weightShipment: 0,
        dimensions: {
            height: 0,
            length: 0,
            width: 0,
        },
        enableSubmitCR: false,
        shipLabel: {
            "orderId": "",
            "orderNumber": "",
            "carrierCode": "fedex",
            "serviceCode": "fedex_home_delivery",
            "packageCode": "package",
            "confirmation": "delivery",
            "shipDate": "2024-09-19",
            "weight": {
                "value": 1,
                "units": "pounds"
            },
            "dimensions": {
                "units": "inches",
                "length": 7,
                "width": 5,
                "height": 6
            },
            "shipFrom": {
                "name": "Shipping Department",
                "company": "Detroit Axle",
                "street1": "2000 W. 8 Mile Road",
                "street2": null,
                "street3": null,
                "city": "El Paso",
                "state": "TX",
                "postalCode": "79922",
                "country": "US",
                "phone": "(888) 583-0255",
                "residential": false
            },
            "shipTo": {
                "name": "Detroit Axle",
                "company": "DETROIT AXLE",
                "street1": "20446 W WARREN AVE",
                "street2": null,
                "street3": null,
                "city": "DETROIT",
                "state": "DT",
                "postalCode": "48228",
                "country": "US",
                "phone": "(999) 999-9999",
                "residential": false
            },
            "insuranceOptions": null,
            "internationalOptions": null,
            "advancedOptions": null,
            "testLabel": false
        },
        trackingNumber: ''
    },
    methods: {
        clean() {
            this.table.destroy()
            document.getElementById("table-order-lines").innerHTML = "";
            this.customerOrder = ''
            this.salesOrder = null
            this.shipmentLines = []
            this.myModal = null
            this.table = null
            this.lines = []
            this.isLoading = false
            this.enableSubmitCR = false
            this.weightShipment = 0
            this.dimensions = {
                height: 0,
                length: 0,
                width: 0,
            }
        },
        async getSalesOrder() {
            if (this.customerOrder.trim().length <= 0) {
                sweetAlertAutoClose('error', "Empty fields, please type the customer order")
                return
            }

            if (this.salesOrder != null) {
                sweetAlertAutoClose('error', "Error")
                return
            }
            this.isLoading = true
            const existsCustomerReturn = await this.existCustomerReturn()

            if (existsCustomerReturn) {
                sweetAlertAutoClose('error', "CR exists for this customer order number")
                this.isLoading = false
                this.customerOrder = ''
            } else {
                this.getCustomerReturn()
            }

        },
        async existCustomerReturn() {
            try {
                const response = await fetchData('/customer-return/sales-order', {
                    order_number: this.customerOrder.trim(),
                    type: "Customer Return"
                })

                if (typeof response == "object" && "order" in response) {
                    return true;
                } else {
                    return false;
                }
            } catch (error) {
                console.error(error);
                return true;
            }
        },
        async getCustomerReturn() {
            try {
                this.lines = []
                const response = await fetchData('/customer-return/sales-order', {
                    order_number: this.customerOrder.trim(),
                    type: 'Sales Order'
                })
                if (typeof response == "object") {
                    this.salesOrder = response
                    this.getShipmentLines()
                } else {
                    this.isLoading = false
                    this.customerOrder = ''
                    sweetAlertAutoClose('error', "Sales order not found with the entered order number")
                }
            } catch (error) {
                console.error(error);
            }
        },
        async createShipLabel(weight, pushTracking = false) {

            if (this.shipLabel == null) {
                sweetAlertAutoClose('error', 'Shipment lines not found')
                return
            }
            this.shipLabel.orderNumber = this.customerOrder.trim()
            this.shipLabel.orderId = this.customerOrder.trim()

            this.shipLabel.weight.value = weight

            axios({
                method: 'post',
                url: '/customer-return/create-ship-label',
                data: {
                    params: this.shipLabel
                }
            })
                .then((response) => {
                    if (response.data.status === 200) {
                        this.trackingNumber = response.data.trackingNumber
                        if (pushTracking) {
                            this.pushTrackingNumber()
                            this.clean()
                        }
                        if (response.data.pdf_url) {
                            window.open(response.data.pdf_url, '_blank');
                        }
                    } else {
                        console.error('Error:', data.message);
                    }

                }).catch(error => {
                    console.error(error);
                });
        },
        printLabelsModal() {
            Swal.fire({
                title: 'Please enter the number of labels to create',
                html: '<input id="swal-input1" class="swal2-input" placeholder="type label weight">',
                focusConfirm: false,
                preConfirm: () => {
                    const input1 = document.getElementById('swal-input1').value;

                    if (!input1) {
                        Swal.showValidationMessage('Empty value, Add weight');
                        return false;
                    }

                    if (!input1 || isNaN(input1) || input1 < 0 || input1 > 10 || !Number.isInteger(Number(input1))) {
                        Swal.showValidationMessage('Please enter an integer between 0 and 10');
                        return false;
                    }

                    return input1;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    this.showAlerts(result.value);
                }
            });
        },
        async showAlerts(numberLabels) {
            for (let index = 1; index <= numberLabels; index++) {
                await Swal.fire({
                    title: 'Add Weight for the first label ' + index + ' / ' + numberLabels,
                    html: '<input id="swal-input1" class="swal2-input" placeholder="Primer valor">',
                    focusConfirm: false,
                    preConfirm: () => {
                        const input1 = document.getElementById('swal-input1').value;

                        if (!input1) {
                            Swal.showValidationMessage('Empty value, Add weight');
                            return false;
                        }

                        if (input1 == null || input1.trim() == "" || isNaN(input1)) {
                            Swal.showValidationMessage("Please enter a valid number for weight.");
                            return false
                        }

                        return input1;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.createShipLabel(result.value, index == numberLabels);
                    }
                });
            }
        },
        async getShipmentLines() {
            try {
                const response = await fetchData('/customer-return/shipment-lines', {
                    order_number: this.customerOrder.trim(),
                })

                if (typeof response == "object") {
                    if (Array.isArray(response['shipment']) && Object.keys(response['shipment']).length > 1) {
                        for (let index = 0; index < response['shipment'].length; index++) {

                            const responseShipmentLines = await fetchData('/customer-return/shipment-lines', {
                                order_number: response['shipment'][index]["shipmentNumber"],
                                useShipmentAPI: true,
                            })

                            if (typeof responseShipmentLines == "object") {
                                if (responseShipmentLines.shipment?.lines !== null) {
                                    this.shipmentLines.push(responseShipmentLines.shipment?.orders.order.lines?.line)

                                }
                            }
                        }
                    } else {

                        const responseShipmentLines = await fetchData('/customer-return/shipment-lines', {
                            order_number: response['shipment']["shipmentNumber"],
                            useShipmentAPI: true,
                        })

                        if (typeof responseShipmentLines == "object") {
                            if (responseShipmentLines.shipment?.orders.order.lines !== null) {
                                this.shipmentLines.push(responseShipmentLines.shipment?.orders.order.lines?.line)

                            }
                        }
                    }
                }
                this.isLoading = false
                this.lines.push(this.shipmentLines.length > 0 ? this.shipmentLines[0] : [])

                const table = await this.initializeTabulator(Array.isArray(this.lines[0]) ? this.lines[0] : this.lines)
                if (table)
                    this.enableSubmitCR = true

            } catch (error) {
                console.error(error);
                this.lines = [];
            }
        },
        pushTrackingNumber() {
            this.salesOrder["order"][0]["trackingNumber"] = this.trackingNumber
            var parameters = {
                order: this.salesOrder,
                updateTracking: true
            }

            axios({
                method: 'post',
                url: '/rma',
                data: parameters
            })
                .then((response) => {
                    if (response.status == 200) {
                        sweetAlertAutoClose('success', "RMA Created successfully")
                        this.isLoading = false
                    }
                }).catch(error => {
                    sweetAlertAutoClose('error', "something went wrong, please contact IT")
                    console.error(error)
                });
        },
        validateRows(data) {
            var flag = false

            data.forEach(element => {
                if (element['qty'] > 0) {
                    flag = true
                }
            });
            return flag
        },
        submitData(option = 'partial') {
            var inst = this

            if (this.salesOrder == null) {
                sweetAlertAutoClose('error', 'Empty Fields')
                return
            }

            var tableData = this.table.getData() ?? []

            if (tableData.length <= 0) {
                sweetAlertAutoClose('error', 'No Records to store')
                return
            }

            if (option == 'full') {
                if (tableData.length > 0) {
                    tableData.forEach(element => {
                        element['qty'] = element['shippedPackQuantity']
                    });
                }
            }

            if (!this.validateRows(tableData)) {
                sweetAlertAutoClose('error', 'All shipment lines are zero')
                return
            }

            this.calculateDimensionsAndWeight(tableData)
            this.isLoading = true
            var parameters = {
                order: inst.salesOrder,
                shipmentLines: tableData
            }

            axios({
                method: 'post',
                url: '/rma',
                data: parameters
            })
                .then((response) => {
                    if (response.status == 200) {
                        this.printLabel(response.data.data.message.response)

                    }
                }).catch(error => {
                    sweetAlertAutoClose('error', "something went wrong, please contact IT")
                    console.error(error)
                });

        },
        printLabel(message) {
            Swal.fire({
                title: "Download Shipping Label?",
                text: message?.description ?? "",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Download",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    this.printLabelsModal()
                } else {
                    this.clean()
                }
            });
        },
        async initializeTabulator(data = []) {
            return new Promise((resolve, reject) => {
                this.table = new Tabulator("#table-order-lines", {
                    height: 250,
                    placeholder: "No Data Available",
                    data: data,
                    layout: "fitColumns",
                    columns: [{
                        title: "Line Number",
                        field: "shipmentLineNumber",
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
                        title: "Shipped Pack Quantity",
                        field: "shippedPackQuantity",
                    },
                    {
                        title: "Qty to Receive",
                        field: "qty",
                        editor: dateEditor,
                        validator: "integer",
                        editable: editCheck,
                        cellEdited: (cell) => {
                            let rowData = cell.getRow().getData();
                            let newValue = cell.getValue();
                            let oldValue = cell.getOldValue();
                            let weight = parseFloat(rowData.pack.weight);

                            if (oldValue > 0) {
                                this.weightShipment -= weight;
                            }

                            if (newValue > 0) {
                                this.weightShipment += weight;
                            }
                        }
                    }
                    ],
                });

                this.table.on("tableBuilt", () => {
                    resolve(this.table);
                });

                this.table.on("renderError", (error) => {
                    reject(null);
                });
            })
        },
        calculateDimensionsAndWeight(tableData) {
            this.weightShipment = 0
            tableData.forEach(element => {
                if (element["qty"] != null && parseInt(element["qty"]) > 0) {
                    this.weightShipment += parseFloat(element['pack']['weight'])
                }
            });

        }

    },
    computed: {
        orderWeight() {
            if (this.lines.length > 0) {
                if (Array.isArray(this.lines[0]))
                    return this.lines[0][0]["container"]["weight"]["weight"]
                else
                    return this.lines[0]["container"]["weight"]["weight"]
            } else
                return ''
        },
        getUpdatedDate() {
            return this.salesOrder?.order[0].updatedDateTime ?? ''
        },
        getCreatedDate() {
            return this.salesOrder?.order[0].createdDateTime ?? ''
        },
        getCustomerOrder() {
            return this.salesOrder?.order[0].customerOrderNumber ?? ''
        },
        getOrderSource() {
            return this.salesOrder?.order[0].orderSource ?? ''
        },
        getSalesOrderProperty() {
            return this.salesOrder?.order[0].number ?? ''
        },
        getCurrentStatus() {
            return this.salesOrder?.order[0].status ?? ''
        }
    }
});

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
        var maxValue = row.getCell("shippedPackQuantity").getValue();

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