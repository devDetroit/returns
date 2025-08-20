<template>
    <div>
        <form @submit.prevent="submitForm">
            <input type="file" ref="file" @change="handleFileUpload" />
            <button type="submit">Upload Excel</button>
        </form>
        <p v-if="uploadMessage">{{ uploadMessage }}</p>
    </div>
</template>

<script>
export default {
    data() {
        return {
            file: null,
            uploadMessage: '',
        };
    },
    methods: {
        handleFileUpload(event) {
            this.file = event.target.files[0];
        },
        async submitForm() {
            if (!this.file) {
                this.uploadMessage = 'Please select a file to upload.';
                return;
            }

            const formData = new FormData();
            formData.append('file', this.file);

            try {
                const response = await fetch('/load/data', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                    body: formData,
                });

                if (response.ok) {
                    this.uploadMessage = 'File imported successfully!';
                } else {
                    this.uploadMessage = 'There was an error uploading the file.';
                }
            } catch (error) {
                this.uploadMessage = 'There was an error uploading the file.';
                console.error('Error:', error);
            }
        },
    },
};
</script>
