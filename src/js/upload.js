document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('fileInput');
    const dropZone = document.querySelector('.drop-zone');

    if (fileInput && dropZone) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                
                const fileName = this.files[0].name;
                dropZone.querySelector('p').innerHTML = '<strong>Ficheiro selecionado:</strong> ' + fileName;
                dropZone.style.borderColor = '#26de81'; 
                dropZone.style.background = '#f0fff4'; 
            }
        });
    }
});