// ==================== SPLASH SCREEN CONTROLLER ====================
  const splashScreen = document.getElementById('splashScreen');
  const enterAppBtn = document.getElementById('enterAppBtn');

  function dismissSplashScreen() {
    if (!splashScreen || splashScreen.classList.contains('is-leaving')) return;
    splashScreen.classList.add('is-leaving');
    document.body.classList.remove('splash-active');

    setTimeout(() => {
      splashScreen.remove();
    }, 700);
  }

  if (splashScreen) {
    if (enterAppBtn) {
      enterAppBtn.addEventListener('click', dismissSplashScreen);
    }

    document.addEventListener('keydown', (e) => {
      if ((e.key === 'Enter' || e.key === ' ') && document.getElementById('splashScreen')) {
        e.preventDefault();
        dismissSplashScreen();
      }
    });
  }

document.addEventListener('DOMContentLoaded', () => {
  const MAX_GENRES = 5;
  const CATALOG_ITEMS_PER_PAGE = 10;

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
  }

  function formatRupiah(amount) {
    const num = Number(amount) || 0;
    return num > 0 ? 'Rp ' + num.toLocaleString('id-ID') : 'Rp 0 (Tidak ada denda)';
  }

  // ==================== PENGELOLA PILIHAN GENRE (MAKS. 5) ====================
  function createGenreManager({ selectId, containerId, counterId, hiddenInputId }) {
    const selectEl = document.getElementById(selectId);
    const containerEl = document.getElementById(containerId);
    const counterEl = document.getElementById(counterId);
    const hiddenEl = document.getElementById(hiddenInputId);

    if (!selectEl || !containerEl || !counterEl || !hiddenEl) return null;

    let selected = [];

    const render = () => {
      counterEl.textContent = `${selected.length}/${MAX_GENRES} dipilih`;
      hiddenEl.value = selected.join(',');

      containerEl.innerHTML = selected.map((genre, idx) => `
        <span class="genre-chip">
          ${escapeHtml(genre)}
          <button type="button" class="genre-chip-remove" data-remove-idx="${idx}" title="Hapus genre">&times;</button>
        </span>
      `).join('');

      Array.from(selectEl.options).forEach((opt) => {
        if (!opt.value) {
          opt.textContent = selected.length >= MAX_GENRES
            ? '-- Maksimal 5 Genre Tercapai --'
            : '-- Pilih Genre (Maksimal 5) --';
          return;
        }
        opt.disabled = selected.includes(opt.value);
      });

      selectEl.disabled = selected.length >= MAX_GENRES;
      selectEl.value = '';
    };

    selectEl.addEventListener('change', () => {
      const value = selectEl.value;
      if (!value) return;

      if (selected.length >= MAX_GENRES) {
        alert(`Maksimal hanya bisa memilih ${MAX_GENRES} genre.`);
        selectEl.value = '';
        return;
      }

      if (!selected.includes(value)) {
        selected.push(value);
        render();
      }
    });

    containerEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-remove-idx]');
      if (!btn) return;
      const idx = Number(btn.getAttribute('data-remove-idx'));
      selected.splice(idx, 1);
      render();
    });

    return {
      setGenres(list) {
        selected = Array.isArray(list) ? list.slice(0, MAX_GENRES) : [];
        render();
      },
      getGenres() {
        return [...selected];
      },
      focusSelect() {
        selectEl.focus();
      }
    };
  }

  // ==================== HALAMAN 1: KATALOG BUKU (index.php) ====================
  const bookModal = document.getElementById('bookModal');
  const openBookModalBtn = document.getElementById('openBookModalBtn');
  const closeModalBtn = document.getElementById('closeModalBtn');
  const cancelModalBtn = document.getElementById('cancelModalBtn');
  const addBookForm = document.getElementById('addBookForm');
  const inputBookTotalStock = document.getElementById('inputBookTotalStock');
  const inputBookAvailableStock = document.getElementById('inputBookAvailableStock');
  let isAddAvailableManuallyEdited = false;

  const addGenreMgr = createGenreManager({
    selectId: 'selectBookGenre',
    containerId: 'selectedGenresContainer',
    counterId: 'genreCounter',
    hiddenInputId: 'hiddenBookGenres'
  });

  if (inputBookTotalStock && inputBookAvailableStock) {
    inputBookTotalStock.addEventListener('input', () => {
      const totalVal = inputBookTotalStock.value;
      if (totalVal !== '') {
        inputBookAvailableStock.max = totalVal;
        if (!isAddAvailableManuallyEdited) {
          inputBookAvailableStock.value = totalVal;
        }
      }
    });

    inputBookAvailableStock.addEventListener('input', () => {
      isAddAvailableManuallyEdited = true;
    });
  }

  const closeAddModal = () => {
    if (!bookModal) return;
    bookModal.classList.add('hidden');
    if (addBookForm) addBookForm.reset();
    if (addGenreMgr) addGenreMgr.setGenres([]);
    isAddAvailableManuallyEdited = false;
  };

  if (openBookModalBtn && bookModal) {
    openBookModalBtn.addEventListener('click', () => {
      if (addGenreMgr) addGenreMgr.setGenres([]);
      isAddAvailableManuallyEdited = false;
      if (inputBookTotalStock && inputBookAvailableStock) {
        inputBookTotalStock.value = 1;
        inputBookAvailableStock.value = 1;
        inputBookAvailableStock.max = 1;
      }
      bookModal.classList.remove('hidden');
    });
  }

  if (closeModalBtn) closeModalBtn.addEventListener('click', closeAddModal);
  if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeAddModal);
  if (bookModal) {
    bookModal.addEventListener('click', (e) => {
      if (e.target === bookModal) closeAddModal();
    });
  }

  if (addBookForm) {
    addBookForm.addEventListener('submit', (e) => {
      if (inputBookTotalStock && inputBookAvailableStock) {
        const total = Number(inputBookTotalStock.value);
        const available = Number(inputBookAvailableStock.value);
        if (available > total || available < 0 || total < 1) {
          e.preventDefault();
          alert('Stok tersedia harus bernilai antara 0 hingga jumlah stok total.');
          inputBookAvailableStock.focus();
          return;
        }
      }

      if (addGenreMgr && addGenreMgr.getGenres().length === 0) {
        e.preventDefault();
        alert('Pilih minimal 1 genre buku (maksimal 5 genre).');
        addGenreMgr.focusSelect();
      }
    });
  }

  // Right Deep Navy Detail Panel (Hanya muncul saat buku diklik)
  const detailSidebar = document.getElementById('detailSidebar');
  const closeDetailSidebarBtn = document.getElementById('closeDetailSidebarBtn');
  const rightCoverPreview = document.getElementById('rightCoverPreview');
  const rightBookTitle = document.getElementById('rightBookTitle');
  const rightBookAuthor = document.getElementById('rightBookAuthor');
  const rightBookCategory = document.getElementById('rightBookCategory');
  const rightBookYear = document.getElementById('rightBookYear');
  const rightBookTotal = document.getElementById('rightBookTotal');
  const rightBookAvail = document.getElementById('rightBookAvail');
  const rightBookGenres = document.getElementById('rightBookGenres');
  const rightBookSynopsis = document.getElementById('rightBookSynopsis');
  const deleteBookIdInput = document.getElementById('deleteBookId');
  const deleteBookForm = document.getElementById('deleteBookForm');
  const openEditModalBtn = document.getElementById('openEditModalBtn');

  let currentBook = null;
  let currentCardNumber = 1;

  if (deleteBookForm) {
    deleteBookForm.addEventListener('submit', (e) => {
      if (!confirm('Apakah Anda yakin ingin menghapus buku ini?')) {
        e.preventDefault();
      }
    });
  }

  function closeRightDetailSidebar() {
    if (!detailSidebar) return;
    detailSidebar.classList.add('hidden');
    currentBook = null;
    document.querySelectorAll('.js-book-item').forEach((el) => {
      el.classList.remove('is-selected');
    });
  }

  if (closeDetailSidebarBtn) {
    closeDetailSidebarBtn.addEventListener('click', closeRightDetailSidebar);
  }

  function openRightDetailSidebar(book, cardNumber) {
    if (!detailSidebar) return;

    currentBook = book;
    currentCardNumber = cardNumber;
    if (deleteBookIdInput) deleteBookIdInput.value = book.id;

    document.querySelectorAll('.js-book-item').forEach((el) => {
      const sameId = Number(el.getAttribute('data-book-id')) === Number(book.id);
      el.classList.toggle('is-selected', sameId);
    });

    const stokTotal = Number(book.stok_total ?? 1);
    const stokTersedia = Number(book.stok_tersedia ?? stokTotal);

    if (rightCoverPreview) {
      if (book.cover) {
        rightCoverPreview.innerHTML = `<img src="${escapeHtml(book.cover)}" alt="Cover ${escapeHtml(book.judul || '')}" class="cover-image" />`;
      } else {
        rightCoverPreview.innerHTML = `
          <span class="cover-placeholder-text">Cover</span>
          <span class="cover-placeholder-num">${cardNumber}</span>
        `;
      }
    }

    if (rightBookTitle) rightBookTitle.textContent = book.judul || '-';
    if (rightBookAuthor) rightBookAuthor.textContent = `${book.pengarang || '-'} • ${book.penerbit || '-'}`;
    if (rightBookCategory) rightBookCategory.textContent = book.kategori || '-';
    if (rightBookYear) rightBookYear.textContent = book.tahun_terbit || '-';
    if (rightBookTotal) rightBookTotal.textContent = `${stokTotal}`;
    if (rightBookAvail) rightBookAvail.textContent = `${stokTersedia}`;

    if (rightBookGenres) {
      const genresList = Array.isArray(book.genres) ? book.genres : [];
      rightBookGenres.innerHTML = genresList
        .map(g => `<span class="detail-genre-pill">${escapeHtml(g)}</span>`)
        .join('');
    }

    if (rightBookSynopsis) {
      const hasSynopsis = book.sinopsis && book.sinopsis.trim().length > 0;
      rightBookSynopsis.textContent = hasSynopsis
        ? book.sinopsis
        : 'Tidak ada sinopsis untuk buku ini.';
    }

    detailSidebar.classList.remove('hidden');
  }

  document.querySelectorAll('.js-book-item').forEach((card) => {
    card.addEventListener('click', () => {
      const rawData = card.getAttribute('data-book');
      if (!rawData) return;
      const book = JSON.parse(rawData);
      const cardNum = Number(card.getAttribute('data-card-num')) || 1;
      openRightDetailSidebar(book, cardNum);
    });
  });

  // Filter Kategori, Pencarian, & Pagination (Maks. 10 buku per halaman)
  const catalogSection = document.getElementById('catalogSection');
  const catalogCategoryTabs = document.getElementById('catalogCategoryTabs');
  const catalogSearchInput = document.getElementById('catalogSearchInput');
  const bookGrid = document.getElementById('bookGrid');
  const catalogPagination = document.getElementById('catalogPagination');
  const paginationInfo = document.getElementById('paginationInfo');
  const paginationControls = document.getElementById('paginationControls');

  let activeCatalogCategory = 'all';
  let currentCatalogPage = 1;

  function renderCatalogPagination(totalItems, totalPages, startIdx, endIdx) {
    if (!catalogPagination || !paginationInfo || !paginationControls) return;

    if (totalPages <= 1) {
      catalogPagination.classList.add('hidden');
      paginationInfo.textContent = '';
      paginationControls.innerHTML = '';
      return;
    }

    catalogPagination.classList.remove('hidden');
    paginationInfo.textContent = `Menampilkan ${startIdx + 1}–${Math.min(endIdx, totalItems)} dari ${totalItems} buku`;

    let buttonsHtml = `
      <button type="button" class="page-btn" data-page="${currentCatalogPage - 1}" ${currentCatalogPage === 1 ? 'disabled' : ''}>
        &lsaquo; Prev
      </button>
    `;

    for (let page = 1; page <= totalPages; page++) {
      buttonsHtml += `
        <button type="button" class="page-btn ${page === currentCatalogPage ? 'active' : ''}" data-page="${page}">
          ${page}
        </button>
      `;
    }

    buttonsHtml += `
      <button type="button" class="page-btn" data-page="${currentCatalogPage + 1}" ${currentCatalogPage === totalPages ? 'disabled' : ''}>
        Next &rsaquo;
      </button>
    `;

    paginationControls.innerHTML = buttonsHtml;
  }

  function applyCatalogFilter(resetPage = true) {
    if (!bookGrid) return;
    const cards = Array.from(bookGrid.querySelectorAll('.cat-slot'));
    if (cards.length === 0) {
      if (catalogPagination) catalogPagination.classList.add('hidden');
      return;
    }

    if (resetPage) {
      currentCatalogPage = 1;
    }

    const query = (catalogSearchInput ? catalogSearchInput.value : '').trim().toLowerCase();
    const matchedCards = [];

    cards.forEach((card) => {
      const cat = card.getAttribute('data-category') || '';
      const search = card.getAttribute('data-search') || '';

      const matchCat = activeCatalogCategory === 'all' || cat === activeCatalogCategory;
      const matchSearch = query === '' || search.includes(query);

      if (matchCat && matchSearch) {
        matchedCards.push(card);
      }
      card.style.display = 'none';
    });

    let emptyFilterMsg = document.getElementById('emptyCatalogFilterMsg');
    if (matchedCards.length === 0) {
      if (!emptyFilterMsg) {
        emptyFilterMsg = document.createElement('p');
        emptyFilterMsg.id = 'emptyCatalogFilterMsg';
        emptyFilterMsg.className = 'empty-state';
        emptyFilterMsg.textContent = 'Tidak ada buku yang sesuai kategori atau kata kunci pencarian.';
        bookGrid.appendChild(emptyFilterMsg);
      }
      renderCatalogPagination(0, 0, 0, 0);
      return;
    } else if (emptyFilterMsg) {
      emptyFilterMsg.remove();
    }

    const totalPages = Math.ceil(matchedCards.length / CATALOG_ITEMS_PER_PAGE);
    if (currentCatalogPage > totalPages) currentCatalogPage = totalPages;
    if (currentCatalogPage < 1) currentCatalogPage = 1;

    const startIdx = (currentCatalogPage - 1) * CATALOG_ITEMS_PER_PAGE;
    const endIdx = startIdx + CATALOG_ITEMS_PER_PAGE;

    matchedCards.slice(startIdx, endIdx).forEach((card) => {
      card.style.display = '';
    });

    renderCatalogPagination(matchedCards.length, totalPages, startIdx, endIdx);
  }

  if (paginationControls) {
    paginationControls.addEventListener('click', (e) => {
      const btn = e.target.closest('.page-btn');
      if (!btn || btn.disabled) return;

      const targetPage = Number(btn.getAttribute('data-page'));
      if (!targetPage || targetPage === currentCatalogPage) return;

      currentCatalogPage = targetPage;
      applyCatalogFilter(false);

      if (catalogSection) {
        catalogSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  }

  if (catalogCategoryTabs) {
    catalogCategoryTabs.addEventListener('click', (e) => {
      const tab = e.target.closest('.cat-pill');
      if (!tab) return;
      catalogCategoryTabs.querySelectorAll('.cat-pill').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      activeCatalogCategory = tab.getAttribute('data-category') || 'all';
      applyCatalogFilter(true);
    });
  }

  if (catalogSearchInput) {
    catalogSearchInput.addEventListener('input', () => applyCatalogFilter(true));
  }

  // Terapkan pagination 10 buku/halaman saat halaman dimuat
  applyCatalogFilter(true);

  // Modal Update Buku
  const editBookModal = document.getElementById('editBookModal');
  const closeEditModalBtn = document.getElementById('closeEditModalBtn');
  const cancelEditModalBtn = document.getElementById('cancelEditModalBtn');
  const editBookForm = document.getElementById('editBookForm');
  const editBookCoverInput = document.getElementById('editBookCover');
  const editCoverPreviewBox = document.getElementById('editCoverPreviewBox');
  const editBookTotalStock = document.getElementById('editBookTotalStock');
  const editBookAvailableStock = document.getElementById('editBookAvailableStock');

  const editGenreMgr = createGenreManager({
    selectId: 'selectEditGenre',
    containerId: 'selectedEditGenresContainer',
    counterId: 'editGenreCounter',
    hiddenInputId: 'hiddenEditGenres'
  });

  if (editBookTotalStock && editBookAvailableStock) {
    editBookTotalStock.addEventListener('input', () => {
      if (editBookTotalStock.value !== '') {
        editBookAvailableStock.max = editBookTotalStock.value;
      }
    });
  }

  function renderEditCoverPreview(book, cardNumber) {
    if (!editCoverPreviewBox) return;

    if (book && book.cover) {
      editCoverPreviewBox.innerHTML = `<img src="${escapeHtml(book.cover)}" alt="Cover ${escapeHtml(book.judul || '')}" class="cover-image" />`;
    } else {
      editCoverPreviewBox.innerHTML = `
        <span class="cover-placeholder-text">Cover</span>
        <span class="cover-placeholder-num">${cardNumber}</span>
      `;
    }
  }

  if (editBookCoverInput && editCoverPreviewBox) {
    editBookCoverInput.addEventListener('change', () => {
      const file = editBookCoverInput.files[0];
      if (!file) {
        renderEditCoverPreview(currentBook, currentCardNumber);
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        editCoverPreviewBox.innerHTML = `<img src="${e.target.result}" alt="Preview Cover Baru" class="cover-image" />`;
      };
      reader.readAsDataURL(file);
    });
  }

  const closeEditModal = () => {
    if (!editBookModal) return;
    editBookModal.classList.add('hidden');
    if (editBookForm) editBookForm.reset();
    if (editGenreMgr) editGenreMgr.setGenres([]);
  };

  if (closeEditModalBtn) closeEditModalBtn.addEventListener('click', closeEditModal);
  if (cancelEditModalBtn) cancelEditModalBtn.addEventListener('click', closeEditModal);
  if (editBookModal) {
    editBookModal.addEventListener('click', (e) => {
      if (e.target === editBookModal) closeEditModal();
    });
  }

  if (openEditModalBtn && editBookModal) {
    openEditModalBtn.addEventListener('click', () => {
      if (!currentBook) return;

      const totalStock = Number(currentBook.stok_total ?? 1);
      const availStock = Number(currentBook.stok_tersedia ?? totalStock);

      document.getElementById('editBookId').value = currentBook.id;
      document.getElementById('editBookTitle').value = currentBook.judul || '';
      document.getElementById('editBookAuthor').value = currentBook.pengarang || '';
      document.getElementById('editBookPublisher').value = currentBook.penerbit || '';
      document.getElementById('editBookYear').value = currentBook.tahun_terbit || '';
      document.getElementById('editBookCategory').value = currentBook.kategori || '';
      document.getElementById('editBookSynopsis').value = currentBook.sinopsis || '';

      if (editBookTotalStock) editBookTotalStock.value = totalStock;
      if (editBookAvailableStock) {
        editBookAvailableStock.value = availStock;
        editBookAvailableStock.max = totalStock;
      }

      renderEditCoverPreview(currentBook, currentCardNumber);

      const coverInfo = document.getElementById('editCurrentCoverInfo');
      if (coverInfo) {
        coverInfo.textContent = currentBook.cover
          ? 'Biarkan kosong jika tidak ingin mengganti cover.'
          : 'Buku ini belum memiliki cover.';
      }

      if (editGenreMgr) {
        editGenreMgr.setGenres(currentBook.genres || []);
      }

      editBookModal.classList.remove('hidden');
    });
  }

  if (editBookForm) {
    editBookForm.addEventListener('submit', (e) => {
      if (editBookTotalStock && editBookAvailableStock) {
        const total = Number(editBookTotalStock.value);
        const available = Number(editBookAvailableStock.value);
        if (available > total || available < 0 || total < 1) {
          e.preventDefault();
          alert('Stok tersedia harus bernilai antara 0 hingga jumlah stok total.');
          editBookAvailableStock.focus();
          return;
        }
      }

      if (editGenreMgr && editGenreMgr.getGenres().length === 0) {
        e.preventDefault();
        alert('Pilih minimal 1 genre buku (maksimal 5 genre).');
        editGenreMgr.focusSelect();
      }
    });
  }

  // ==================== HALAMAN 2: PEMINJAMAN (menu/peminjaman.php) ====================
  const loanModal = document.getElementById('loanModal');
  const openLoanModalBtn = document.getElementById('openLoanModalBtn');
  const closeLoanModalBtn = document.getElementById('closeLoanModalBtn');
  const cancelLoanModalBtn = document.getElementById('cancelLoanModalBtn');
  const addLoanForm = document.getElementById('addLoanForm');
  const inputLoanDate = document.getElementById('inputLoanDate');
  const inputDueDate = document.getElementById('inputDueDate');

  const closeLoanModal = () => {
    if (!loanModal) return;
    loanModal.classList.add('hidden');
  };

  if (openLoanModalBtn && loanModal) {
    openLoanModalBtn.addEventListener('click', () => {
      loanModal.classList.remove('hidden');
    });
  }

  if (closeLoanModalBtn) closeLoanModalBtn.addEventListener('click', closeLoanModal);
  if (cancelLoanModalBtn) cancelLoanModalBtn.addEventListener('click', closeLoanModal);
  if (loanModal) {
    loanModal.addEventListener('click', (e) => {
      if (e.target === loanModal) closeLoanModal();
    });
  }

  if (inputLoanDate && inputDueDate) {
    inputLoanDate.addEventListener('change', () => {
      if (!inputLoanDate.value) return;
      const parts = inputLoanDate.value.split('-').map(Number);
      const base = new Date(parts[0], parts[1] - 1, parts[2]);
      base.setDate(base.getDate() + 7);

      const y = base.getFullYear();
      const m = String(base.getMonth() + 1).padStart(2, '0');
      const d = String(base.getDate()).padStart(2, '0');
      inputDueDate.value = `${y}-${m}-${d}`;
    });
  }

  if (addLoanForm && inputLoanDate && inputDueDate) {
    addLoanForm.addEventListener('submit', (e) => {
      if (inputDueDate.value < inputLoanDate.value) {
        e.preventDefault();
        alert('Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.');
      }
    });
  }

  const loanFilterTabs = document.getElementById('loanFilterTabs');
  const loanSearchInput = document.getElementById('loanSearchInput');
  const loanTableBody = document.getElementById('loanTableBody');
  let activeLoanFilter = 'all';

  function applyLoanFilter() {
    if (!loanTableBody) return;
    const rows = Array.from(loanTableBody.querySelectorAll('.loan-row'));
    if (rows.length === 0) return;

    const query = (loanSearchInput ? loanSearchInput.value : '').trim().toLowerCase();
    let visibleCount = 0;

    rows.forEach((row) => {
      const status = row.getAttribute('data-status') || '';
      const search = row.getAttribute('data-search') || '';

      const matchStatus = activeLoanFilter === 'all' || status === activeLoanFilter;
      const matchSearch = query === '' || search.includes(query);

      if (matchStatus && matchSearch) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    let emptyFilterRow = document.getElementById('emptyFilterRow');
    if (visibleCount === 0) {
      if (!emptyFilterRow) {
        emptyFilterRow = document.createElement('tr');
        emptyFilterRow.id = 'emptyFilterRow';
        emptyFilterRow.innerHTML = `<td colspan="7" class="text-center text-muted empty-table-cell">Tidak ada transaksi peminjaman yang sesuai filter.</td>`;
        loanTableBody.appendChild(emptyFilterRow);
      }
    } else if (emptyFilterRow) {
      emptyFilterRow.remove();
    }
  }

  if (loanFilterTabs) {
    loanFilterTabs.addEventListener('click', (e) => {
      const tab = e.target.closest('.cat-pill');
      if (!tab) return;

      loanFilterTabs.querySelectorAll('.cat-pill').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      activeLoanFilter = tab.getAttribute('data-filter') || 'all';
      applyLoanFilter();
    });
  }

  if (loanSearchInput) {
    loanSearchInput.addEventListener('input', applyLoanFilter);
  }

  const loanDetailModal = document.getElementById('loanDetailModal');
  const loanDetailContent = document.getElementById('loanDetailContent');
  const closeLoanDetailBtn = document.getElementById('closeLoanDetailBtn');
  const closeLoanDetailFooterBtn = document.getElementById('closeLoanDetailFooterBtn');

  const returnLoanForm = document.getElementById('returnLoanForm');
  const extendLoanForm = document.getElementById('extendLoanForm');
  const deleteLoanForm = document.getElementById('deleteLoanForm');
  const returnLoanIdInput = document.getElementById('returnLoanId');
  const extendLoanIdInput = document.getElementById('extendLoanId');
  const deleteLoanIdInput = document.getElementById('deleteLoanId');

  const closeLoanDetailModal = () => {
    if (loanDetailModal) loanDetailModal.classList.add('hidden');
  };

  if (closeLoanDetailBtn) closeLoanDetailBtn.addEventListener('click', closeLoanDetailModal);
  if (closeLoanDetailFooterBtn) closeLoanDetailFooterBtn.addEventListener('click', closeLoanDetailModal);
  if (loanDetailModal) {
    loanDetailModal.addEventListener('click', (e) => {
      if (e.target === loanDetailModal) closeLoanDetailModal();
    });
  }

  if (returnLoanForm) {
    returnLoanForm.addEventListener('submit', (e) => {
      if (!confirm('Konfirmasi pengembalian buku ini?')) {
        e.preventDefault();
      }
    });
  }

  if (extendLoanForm) {
    extendLoanForm.addEventListener('submit', (e) => {
      if (!confirm('Perpanjang masa peminjaman buku ini selama 7 hari?')) {
        e.preventDefault();
      }
    });
  }

  if (deleteLoanForm) {
    deleteLoanForm.addEventListener('submit', (e) => {
      if (!confirm('Apakah Anda yakin ingin menghapus data transaksi peminjaman ini?')) {
        e.preventDefault();
      }
    });
  }

  function openLoanDetail(loan) {
    if (!loanDetailModal || !loanDetailContent) return;

    if (returnLoanIdInput) returnLoanIdInput.value = loan.id;
    if (extendLoanIdInput) extendLoanIdInput.value = loan.id;
    if (deleteLoanIdInput) deleteLoanIdInput.value = loan.id;

    const isReturned = loan.status === 'Dikembalikan';
    if (returnLoanForm) returnLoanForm.style.display = isReturned ? 'none' : 'inline';
    if (extendLoanForm) extendLoanForm.style.display = isReturned ? 'none' : 'inline';

    let badgeClass = 'badge-borrowed';
    if (loan.status === 'Terlambat') badgeClass = 'badge-overdue';
    if (loan.status === 'Dikembalikan') badgeClass = 'badge-returned';

    const coverHtml = loan.book_cover
      ? `<div class="detail-cover">
           <img src="${escapeHtml(loan.book_cover)}" alt="Cover ${escapeHtml(loan.book_title)}" class="cover-image" />
         </div>`
      : `<div class="detail-cover">
           <span class="cover-placeholder-text">Cover</span>
           <span class="cover-placeholder-num">${escapeHtml(loan.book_number)}</span>
         </div>`;

    const fineClass = Number(loan.denda) > 0 ? 'text-fine' : '';

    loanDetailContent.innerHTML = `
      <div>${coverHtml}</div>
      <div class="detail-info-col">
        <div class="detail-badge-row">
          <span class="book-category">${escapeHtml(loan.book_category)}</span>
          <span class="badge ${badgeClass}">${escapeHtml(loan.status)}</span>
        </div>
        <h2 class="detail-title">${escapeHtml(loan.book_title)}</h2>
        <p class="detail-subtitle">Pengarang: ${escapeHtml(loan.book_author)}</p>

        <dl class="detail-meta-list">
          <div class="detail-meta-item">
            <dt>Peminjam</dt>
            <dd>${escapeHtml(loan.member_label)}</dd>
          </div>
          <div class="detail-meta-item">
            <dt>Tanggal Pinjam</dt>
            <dd>${escapeHtml(loan.tanggal_pinjam)}</dd>
          </div>
          <div class="detail-meta-item">
            <dt>Jatuh Tempo</dt>
            <dd>${escapeHtml(loan.jatuh_tempo)}</dd>
          </div>
        </dl>

        <dl class="detail-meta-list-2">
          <div class="detail-meta-item">
            <dt>Tanggal Kembali</dt>
            <dd>${escapeHtml(loan.tanggal_kembali)}</dd>
          </div>
          <div class="detail-meta-item">
            <dt>Denda Keterlambatan</dt>
            <dd class="${fineClass}">${formatRupiah(loan.denda)}</dd>
          </div>
        </dl>
      </div>
    `;

    loanDetailModal.classList.remove('hidden');
  }

  if (loanTableBody) {
    loanTableBody.addEventListener('click', (e) => {
      const row = e.target.closest('.loan-row');
      if (!row) return;

      const rawData = row.getAttribute('data-loan');
      if (!rawData) return;

      openLoanDetail(JSON.parse(rawData));
    });
  }

  // ==================== HALAMAN 3: ANGGOTA (menu/anggota.php) ====================
  const memberModal = document.getElementById('memberModal');
  const openMemberModalBtn = document.getElementById('openMemberModalBtn');
  const closeMemberModalBtn = document.getElementById('closeMemberModalBtn');
  const cancelMemberModalBtn = document.getElementById('cancelMemberModalBtn');

  const closeMemberModal = () => {
    if (!memberModal) return;
    memberModal.classList.add('hidden');
  };

  if (openMemberModalBtn && memberModal) {
    openMemberModalBtn.addEventListener('click', () => {
      memberModal.classList.remove('hidden');
    });
  }

  if (closeMemberModalBtn) closeMemberModalBtn.addEventListener('click', closeMemberModal);
  if (cancelMemberModalBtn) cancelMemberModalBtn.addEventListener('click', closeMemberModal);
  if (memberModal) {
    memberModal.addEventListener('click', (e) => {
      if (e.target === memberModal) closeMemberModal();
    });
  }

  const memberFilterTabs = document.getElementById('memberFilterTabs');
  const memberSearchInput = document.getElementById('memberSearchInput');
  const memberTableBody = document.getElementById('memberTableBody');
  let activeMemberFilter = 'all';

  function applyMemberFilter() {
    if (!memberTableBody) return;
    const rows = Array.from(memberTableBody.querySelectorAll('.member-row'));
    if (rows.length === 0) return;

    const query = (memberSearchInput ? memberSearchInput.value : '').trim().toLowerCase();
    let visibleCount = 0;

    rows.forEach((row) => {
      const group = row.getAttribute('data-filter-group') || '';
      const search = row.getAttribute('data-search') || '';

      const matchGroup = activeMemberFilter === 'all' || group === activeMemberFilter;
      const matchSearch = query === '' || search.includes(query);

      if (matchGroup && matchSearch) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    let emptyMemberRow = document.getElementById('emptyMemberFilterRow');
    if (visibleCount === 0) {
      if (!emptyMemberRow) {
        emptyMemberRow = document.createElement('tr');
        emptyMemberRow.id = 'emptyMemberFilterRow';
        emptyMemberRow.innerHTML = `<td colspan="6" class="text-center text-muted empty-table-cell">Tidak ada anggota yang sesuai filter.</td>`;
        memberTableBody.appendChild(emptyMemberRow);
      }
    } else if (emptyMemberRow) {
      emptyMemberRow.remove();
    }
  }

  if (memberFilterTabs) {
    memberFilterTabs.addEventListener('click', (e) => {
      const tab = e.target.closest('.cat-pill');
      if (!tab) return;

      memberFilterTabs.querySelectorAll('.cat-pill').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      activeMemberFilter = tab.getAttribute('data-filter') || 'all';
      applyMemberFilter();
    });
  }

  if (memberSearchInput) {
    memberSearchInput.addEventListener('input', applyMemberFilter);
  }

  const memberDetailModal = document.getElementById('memberDetailModal');
  const memberDetailContent = document.getElementById('memberDetailContent');
  const closeMemberDetailBtn = document.getElementById('closeMemberDetailBtn');
  const closeMemberDetailFooterBtn = document.getElementById('closeMemberDetailFooterBtn');
  const deleteMemberIdInput = document.getElementById('deleteMemberId');
  const deleteMemberForm = document.getElementById('deleteMemberForm');
  const openEditMemberBtn = document.getElementById('openEditMemberBtn');

  let currentMember = null;

  const closeMemberDetailModal = () => {
    if (memberDetailModal) memberDetailModal.classList.add('hidden');
  };

  if (closeMemberDetailBtn) closeMemberDetailBtn.addEventListener('click', closeMemberDetailModal);
  if (closeMemberDetailFooterBtn) closeMemberDetailFooterBtn.addEventListener('click', closeMemberDetailModal);
  if (memberDetailModal) {
    memberDetailModal.addEventListener('click', (e) => {
      if (e.target === memberDetailModal) closeMemberDetailModal();
    });
  }

  if (deleteMemberForm) {
    deleteMemberForm.addEventListener('submit', (e) => {
      if (!confirm('Apakah Anda yakin ingin menghapus data anggota ini?')) {
        e.preventDefault();
      }
    });
  }

  function openMemberDetail(member) {
    if (!memberDetailModal || !memberDetailContent) return;

    currentMember = member;
    if (deleteMemberIdInput) deleteMemberIdInput.value = member.id;

    const activeCount = Number(member.active_count) || 0;
    const overdueCount = Number(member.overdue_count) || 0;
    const totalHistory = Number(member.total_history) || 0;

    let statusBadge = '<span class="badge badge-returned">Bebas Pinjaman</span>';
    if (overdueCount > 0) {
      statusBadge = `<span class="badge badge-overdue">Terlambat (${overdueCount} Buku)</span>`;
    } else if (activeCount > 0) {
      statusBadge = `<span class="badge badge-borrowed">Sedang Meminjam (${activeCount} Buku)</span>`;
    }

    const safeAddress = member.alamat && member.alamat.trim() !== ''
      ? escapeHtml(member.alamat).replace(/\n/g, '<br>')
      : '<span class="text-muted-italic">Alamat belum diisi.</span>';

    const activeBooks = Array.isArray(member.active_books) ? member.active_books : [];
    const activeBooksHtml = activeBooks.length > 0
      ? `<ul class="member-loans-list">
           ${activeBooks.map(item => `
             <li class="member-loan-item">
               <div>
                 <strong>${escapeHtml(item.judul)}</strong>
                 <div class="member-loan-due">Jatuh tempo: ${escapeHtml(item.jatuh_tempo)}</div>
               </div>
               <span class="badge ${item.status === 'Terlambat' ? 'badge-overdue' : 'badge-borrowed'}">${escapeHtml(item.status)}</span>
             </li>
           `).join('')}
         </ul>`
      : '<p class="text-muted-italic">Tidak ada buku yang sedang dipinjam saat ini.</p>';

    memberDetailContent.innerHTML = `
      <div class="detail-badge-row">
        <span class="book-category font-mono">${escapeHtml(member.kode)}</span>
        ${statusBadge}
      </div>
      <h2 class="detail-title">${escapeHtml(member.nama)}</h2>

      <dl class="detail-meta-list">
        <div class="detail-meta-item">
          <dt>Kontak</dt>
          <dd>${escapeHtml(member.kontak)}</dd>
        </div>
        <div class="detail-meta-item">
          <dt>Pinjaman Aktif</dt>
          <dd>${activeCount} Buku</dd>
        </div>
        <div class="detail-meta-item">
          <dt>Total Riwayat Pinjam</dt>
          <dd>${totalHistory} Transaksi</dd>
        </div>
      </dl>

      <div class="detail-synopsis-box">
        <h4 class="detail-synopsis-label">Alamat</h4>
        <p class="detail-synopsis-text">${safeAddress}</p>
      </div>

      <div class="detail-synopsis-box">
        <h4 class="detail-synopsis-label">Buku yang Sedang Dipinjam</h4>
        ${activeBooksHtml}
      </div>
    `;

    memberDetailModal.classList.remove('hidden');
  }

  if (memberTableBody) {
    memberTableBody.addEventListener('click', (e) => {
      const row = e.target.closest('.member-row');
      if (!row) return;

      const rawData = row.getAttribute('data-member');
      if (!rawData) return;

      openMemberDetail(JSON.parse(rawData));
    });
  }

  const editMemberModal = document.getElementById('editMemberModal');
  const closeEditMemberBtn = document.getElementById('closeEditMemberBtn');
  const cancelEditMemberBtn = document.getElementById('cancelEditMemberBtn');
  const editMemberForm = document.getElementById('editMemberForm');

  const closeEditMemberModal = () => {
    if (!editMemberModal) return;
    editMemberModal.classList.add('hidden');
    if (editMemberForm) editMemberForm.reset();
  };

  if (closeEditMemberBtn) closeEditMemberBtn.addEventListener('click', closeEditMemberModal);
  if (cancelEditMemberBtn) cancelEditMemberBtn.addEventListener('click', closeEditMemberModal);
  if (editMemberModal) {
    editMemberModal.addEventListener('click', (e) => {
      if (e.target === editMemberModal) closeEditMemberModal();
    });
  }

  if (openEditMemberBtn && editMemberModal) {
    openEditMemberBtn.addEventListener('click', () => {
      if (!currentMember) return;

      closeMemberDetailModal();

      document.getElementById('editMemberId').value = currentMember.id;
      document.getElementById('editMemberCode').value = currentMember.kode || '';
      document.getElementById('editMemberName').value = currentMember.nama || '';
      document.getElementById('editMemberContact').value = currentMember.kontak || '';
      document.getElementById('editMemberAddress').value = currentMember.alamat || '';

      editMemberModal.classList.remove('hidden');
    });
  }

  // Tutup modal / panel detail dengan tombol Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAddModal();
      closeEditModal();
      closeLoanModal();
      closeLoanDetailModal();
      closeMemberModal();
      closeMemberDetailModal();
      closeEditMemberModal();
      closeRightDetailSidebar();
    }
  });
});