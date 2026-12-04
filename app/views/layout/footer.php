</main>
<?php if (!empty($isAdminModule)): ?>
    </div>
</div>
<?php elseif (!empty($isRoleModule)): ?>
    </div>
</div>
<?php endif; ?>
<footer class="app-footer text-center border-top">
    <p class="mb-0">&copy; 2025 NerBio. Todos los derechos reservados.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    const popoverList = [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl));
</script>
</body>
</html>
