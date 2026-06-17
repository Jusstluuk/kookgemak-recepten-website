<?php
session_start();
session_unset();
session_destroy();
?>
<script>
  localStorage.removeItem('kookgemak-favs');
  window.location.href = 'index.php';
</script>