document.getElementById('search').addEventListener('input', function () {
  const text = this.value.toLowerCase();
  document.querySelectorAll('.row').forEach(row => row.hidden = !row.textContent.toLowerCase().includes(text));
});
