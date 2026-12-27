<footer class="py-4 bg-light mt-auto">
    <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Developed by Mrs Pepeng La Fortune : <span id="curYr"></span></div>

        </div>
    </div>
</footer>
<script>
var date = new Date();
var year = date.getFullYear();
document.getElementById('curYr').innerHTML = year;
</script>