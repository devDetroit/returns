@extends('bootstrap.layouts.layout')

@section('content')

<!-- Meta tag para el token CSRF -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<div id="upcnumbers">
    <div class="container">
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card shadow-sm p-2 bg-body rounded">
                    <div class="card-body">
                        <h4 class="card-title text-center">UPC/Part Number</h4>
                        <div class="row">
                            <form @submit.prevent="submitForm">
                                <input class="form-control" type="file" ref="file" @change="handleFileUpload" />
                                <br>
                                <template v-if="!hideButton">
                                    <button type="submit" class="btn btn-primary">Upload Excel</button>
                                </template>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    new Vue({
        el: '#upcnumbers',
        data: {
            file: null,
            uploadMessage: '', // Mensaje de estado reactivo
            csrfToken: '', // Almacena el token CSRF
            hideButton: false
        },
        methods: {
            handleFileUpload(event) {
                this.file = event.target.files[0];
                this.uploadMessage = ''; // Resetear el mensaje al seleccionar un nuevo archivo
            },
            async submitForm() {
                if (!this.file) {
                    this.uploadMessage = 'Please select a file to upload.';
                    return;
                }
                this.hideButton = true;
                const formData = new FormData();
                formData.append('file', this.file);

                try {
                    const response = await fetch('/load/data', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: formData,
                    });

                    if (response.ok) {
                        const responseData = await response.json();
                        this.uploadMessage = 'File imported successfully!';
                        console.log('Response Data:', responseData);
                    } else {
                        this.uploadMessage = 'There was an error uploading the file.';
                        console.error('Upload Error:', response.statusText);
                    }
                } catch (error) {
                    this.uploadMessage = 'There was an error uploading the file.';
                    console.error('Error:', error);
                }
                alert(this.uploadMessage)
                this.hideButton = false;
            },
        },
        mounted() {
            // Obtener el token CSRF cuando el componente esté montado
            this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!this.csrfToken) {
                console.error('CSRF token not found');
            }
        },
    });
</script>
@endsection