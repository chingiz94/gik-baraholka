document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const photoDialog = document.querySelector('#photo-dialog');
if (photoDialog && typeof photoDialog.showModal === 'function') {
    const expandedPhoto = photoDialog.querySelector('img');
    document.querySelectorAll('a[data-photo]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            expandedPhoto.src = link.href;
            expandedPhoto.alt = link.querySelector('img').alt;
            photoDialog.showModal();
        });
    });
}
