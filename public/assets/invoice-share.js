const download = document.querySelector('[data-invoice-download]');
const share = document.querySelector('[data-invoice-share]');
const status = document.querySelector('[data-invoice-share-status]');

if (download && share && status && navigator.share && navigator.canShare) {
  const pdfType = 'application/pdf';
  const sample = new File(['%PDF-'], download.download, { type: pdfType });
  if (navigator.canShare({ files: [sample] })) {
    share.hidden = false;
    let file;
    const showStatus = message => {
      status.textContent = message;
      status.hidden = message === '';
    };

    share.addEventListener('click', async () => {
      share.disabled = true;
      showStatus('');
      try {
        if (!file) {
          showStatus('Menyiapkan PDF…');
          const response = await fetch(download.href);
          if (!response.ok || !response.headers.get('Content-Type')?.startsWith(pdfType)) {
            throw new Error('Invalid PDF response');
          }
          file = new File([await response.blob()], download.download, { type: pdfType });
          if (navigator.userActivation && !navigator.userActivation.isActive) {
            showStatus('PDF siap. Ketuk Bagikan PDF untuk melanjutkan.');
            return;
          }
        }
        showStatus('');
        await navigator.share({ files: [file] });
      } catch (error) {
        if (error.name !== 'AbortError') {
          showStatus('PDF belum bisa dibagikan. Gunakan Unduh PDF untuk melampirkannya.');
        }
      } finally {
        share.disabled = false;
      }
    });
  }
}
