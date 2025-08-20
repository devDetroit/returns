<template>
  <div>
    <!-- Button trigger modal -->
    <button type="button" style="background-color: #f48020;" class="btn btn-dark fw-bold" @click="openModal">
      Create Deposco RMA
    </button>

    <!-- Modal -->
    <div class="modal fade" id="createRmModal" tabindex="-1" aria-labelledby="createRmModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="createRmModalLabel">Create Customer Return</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-start">
            <div class="container">
              <div class="row">
                <div class="col-md-12">
                  <div class="mb-3">
                    <label for="CustomerOrder" class="form-label">Customer Order</label>
                    <input type="text" class="form-control form-control-sm" id="CustomerOrder" v-model="customerOrder"
                      placeholder="type customer order and press enter" @keyup.enter.prevent="getSalesOrder">
                  </div>
                </div>
              </div>
              <div class="row justify-content-md-center">
                <div class="col-md-6">
                  <p><strong>Sales Order:</strong> {{ salesOrder?.order[0].number ?? '' }}</p>
                  <p><strong>Current Status:</strong> <span class="fw-bold text-uppercase" style="color: red;">{{
                    salesOrder?.order[0].status ?? '' }}
                    </span></p>
                  <p><strong>Order Source:</strong> {{ salesOrder?.order[0].orderSource ?? '' }}</p>
                </div>
                <div class="col-md-6">
                  <p><strong>Customer Order Number:</strong> {{ salesOrder?.order[0].customerOrderNumber ?? '' }}</p>
                  <p><strong>Created Date:</strong> {{ salesOrder?.order[0].createdDateTime ?? '' }}</p>
                  <p><strong>Updated Date:</strong> {{ salesOrder?.order[0].updatedDateTime ?? '' }}</p>
                </div>
              </div>
              <div class="row">
                <div class="col-md-12">
                  <div id="table-order-lines"></div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="button" class="btn btn-primary">Receive Partial</button>
            <button type="button" class="btn btn-primary" style="background-color: #f48020;">Receive All</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  props: ['url', 'title'],
  data() {
    return {
      customerOrder: '',
      customerReturn: '',
      salesOrder: null,
      myModal: null,
      table: null
    };
  },
  methods: {
    getSalesOrder() {
      if (this.customerOrder.trim().length <= 0) {
        sweetAlertAutoClose('error', "Empty fields, please type the customer order")
        return
      }
      this.getCustomerReturn()

    },
    openModal() {
      this.myModal.toggle()
    },
    getCustomerReturn() {
      let instance = this
      axios({
        method: 'get',
        url: '/customer-return/test',
        params: {
          order_number: this.customerOrder.trim(),
          type: 'Sales Order'
        }
      })
        .then(function (response) {

          if (typeof response.data == "object") {
            instance.salesOrder = response.data
          }

          instance.initializeTabulator(typeof response.data == "object" ? instance.salesOrder['order'][0]['orderLines']['orderLine'] : [])
        }).catch(error => {
          console.log(error.data);
        });


    },
    initializeTabulator(data = []) {

      this.table = new Tabulator("#table-order-lines", {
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
          }
        ],
      });
    },
  },
  mounted() {
    this.myModal = new bootstrap.Modal(document.getElementById('createRmModal'))

  }
};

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

</script>
