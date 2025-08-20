<table class="table">
    <thead>
        <tr>
            <th scope="col">Line Number</th>
            <th scope="col">Item-Number</th>
            <th scope="col">Order Line Status</th>
            <th scope="col">Order Pack Quantity</th>
            <th scope="col">Received Pack Quantity</th>
            <th scope="col">Qty to receive</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($customer_return['order'][0]['orderLines']['orderLine'] as $row)
        <tr>
            <td>{{$row['lineNumber']}}</td>
            <td>{{$row['itemNumber']}}</td>
            <td>{{$row['lineStatus']}}</td>
            <td>{{$row['orderPackQuantity']}}</td>
            <td>{{$row['receivedPackQuantity']}}</td>
        </tr>
        @endforeach
    </tbody>
</table>