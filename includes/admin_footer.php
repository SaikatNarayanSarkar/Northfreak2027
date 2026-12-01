  </div>
</div>

<script>
  const toggle = document.getElementById('admin-menu-toggle');
  const sidebar = document.getElementById('admin-sidebar');
  const backdrop = document.getElementById('admin-backdrop');
  function openMenu(){ sidebar.classList.remove('-translate-x-full'); backdrop.classList.remove('hidden'); }
  function closeMenu(){ sidebar.classList.add('-translate-x-full'); backdrop.classList.add('hidden'); }
  toggle?.addEventListener('click', openMenu);
  backdrop?.addEventListener('click', closeMenu);
</script>
</body>
</html>
