@extends('bootstrap.layouts.layout')


@section('content')
<div id="app">
    <div class="container">
        <div class="row mt-4">

            <div class="col-md-12">
                <div class="card shadow-sm p-2 bg-body rounded">
                    <div class="card-body">
                        @verbatim
                        <h4 class="card-title text-center">Create RMA Deposco</h4>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label for="CustomerOrder" class="form-label">Customer Order</label>
                                    <input type="text" class="form-control" id="CustomerOrder" v-model="customerOrder"
                                        placeholder="type customer order and press enter" @keyup.enter.prevent="getSalesOrder" :disabled="isLoading">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <p><strong>Sales Order:</strong> {{ getSalesOrderProperty }}</p>
                                <p><strong>Current Status:</strong> <span class="fw-bold text-uppercase" style="color: red;">{{ getCurrentStatus }}</span></p>
                                <p><strong>Order Source:</strong> {{ getOrderSource }}</p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Customer Order Number:</strong> {{ getCustomerOrder }}</p>
                                <p><strong>Created Date:</strong> {{ getCreatedDate }}</p>
                                <p><strong>Updated Date:</strong> {{ getUpdatedDate }}</p>
                            </div>
                            <div class="col-md-4">
                                <p><strong>Order Weigth:</strong> {{ orderWeight }}</p>
                                <p><strong>Weigth Items:</strong> {{ weightShipment }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mt-4">
                                <div id="table-order-lines"></div>
                            </div>
                        </div>
                        <div class="row" v-show="enableSubmitCR">
                            <div class="modal-footer">
                                <div v-show="!isLoading">
                                    <button type="button" class="btn btn-secondary" @click="clean">Cancel</button>
                                    <button type="button" class="btn btn-primary" @click="submitData('partial')">Receive Partial</button>
                                    <button type="button" class="btn btn-primary" @click="submitData('full')" style="background-color: #f48020;">Receive All</button>
                                </div>
                                <div class="spinner-border text-primary" role="status" v-show="isLoading">
                                    <span class="sr-only">Loading...</span>
                                </div>
                            </div>
                        </div>
                        @endverbatim
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{asset('/js/rma-create.js')}}"></script>
@endsection