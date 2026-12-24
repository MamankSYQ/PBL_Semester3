(() => {
  "use strict";

  const button = document.querySelector("[data-owner-pdf]");
  if (!button) return;

  const reportType = button.dataset.ownerPdf;
  const reportTitles = {
    transactions: "Laporan Transaksi",
    employees: "Laporan Karyawan",
    finance: "Laporan Keuangan",
  };

  const textOf = (selector, fallback = "-") => {
    const element = document.querySelector(selector);
    const value = element?.textContent?.replace(/\s+/g, " ").trim();
    return value || fallback;
  };

  const selectedText = (selector, fallback = "Semua periode") => {
    const element = document.querySelector(selector);
    const option = element?.selectedOptions?.[0];
    return String(option?.textContent || element?.value || fallback).trim();
  };

  const getPeriod = () => {
    if (reportType === "transactions") {
      const period = selectedText("#owner-report-period", "Semua");
      const search = document.querySelector("#owner-report-search")?.value?.trim();
      return search ? `${period} | Pencarian: ${search}` : period;
    }

    if (reportType === "finance") {
      return `${selectedText("#owner-finance-month", "Semua bulan")} ${selectedText("#owner-finance-year", "Semua tahun")}`;
    }

    const attendancePeriod = `${selectedText("#owner-employee-month", "Semua bulan")} ${selectedText("#owner-employee-year", "Semua tahun")}`;
    const validationPeriod = document.querySelector("#owner-validation-section [data-period-label]")?.textContent?.replace(/^Menampilkan:\s*/i, "").trim();
    const payrollPeriod = document.querySelector("#owner-payroll-section [data-period-label]")?.textContent?.replace(/^Menampilkan:\s*/i, "").trim();
    return [
      `Rekap kehadiran: ${attendancePeriod}`,
      validationPeriod ? `Validasi: ${validationPeriod}` : "",
      payrollPeriod ? `Penggajian: ${payrollPeriod}` : "",
    ].filter(Boolean).join(" | ");
  };

  const makeElement = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = String(text);
    return element;
  };

  const createDocumentRoot = () => {
    let root = document.getElementById("owner-pdf-document");
    if (!root) {
      root = document.createElement("div");
      root.id = "owner-pdf-document";
      root.className = "owner-pdf-document";
      root.setAttribute("aria-hidden", "true");
      document.body.append(root);
    }
    root.replaceChildren();
    return root;
  };

  const addDocumentHeader = (root, title, period, now) => {
    const header = makeElement("header", "pdf-report-header");
    header.append(
      makeElement("p", "pdf-report-brand", "WASHUP · MAJU BERSAMA CAR WASH 2"),
      makeElement("h1", "", title.toUpperCase()),
      makeElement("p", "pdf-report-period", `Periode: ${period}`),
      makeElement("p", "pdf-report-date", `Dicetak pada: ${now.toLocaleString("id-ID", { dateStyle: "long", timeStyle: "short" })}`),
    );
    root.append(header);
  };

  const addSummaryTable = (root, title, selectors) => {
    const values = selectors
      .map(([label, selector]) => ({ label, value: textOf(selector, "0") }))
      .filter((item) => item.value !== "-");
    if (!values.length) return;

    const section = makeElement("section", "pdf-report-section");
    section.append(makeElement("h2", "pdf-report-section-title", title));
    const table = makeElement("table", "pdf-report-summary-table");
    const tbody = document.createElement("tbody");
    values.forEach(({ label, value }) => {
      const row = document.createElement("tr");
      row.append(makeElement("th", "", label), makeElement("td", "", value));
      tbody.append(row);
    });
    table.append(tbody);
    section.append(table);
    root.append(section);
  };

  const addCardSummaryTable = (root, title, containerSelector) => {
    const container = document.querySelector(containerSelector);
    const cards = [...(container?.querySelectorAll(".payroll-summary-card") || [])];
    if (!cards.length) return;

    const section = makeElement("section", "pdf-report-section");
    section.append(makeElement("h2", "pdf-report-section-title", title));
    const table = makeElement("table", "pdf-report-summary-table");
    const tbody = document.createElement("tbody");

    cards.forEach((card) => {
      const label = card.querySelector("span")?.textContent?.replace(/\s+/g, " ").trim();
      const value = card.querySelector("strong")?.textContent?.replace(/\s+/g, " ").trim();
      if (!label && !value) return;
      const row = document.createElement("tr");
      row.append(makeElement("th", "", label || "Keterangan"), makeElement("td", "", value || "-"));
      tbody.append(row);
    });

    if (!tbody.children.length) return;
    table.append(tbody);
    section.append(table);
    root.append(section);
  };

  const getTableHeading = (tbody) => {
    const section = tbody.closest("section");
    return section?.querySelector(".section-heading h2")?.textContent?.trim()
      || section?.querySelector("h2")?.textContent?.trim()
      || "Rincian Data";
  };

  const addDataTable = (root, tbodyId, options = {}) => {
    const sourceBody = document.getElementById(tbodyId);
    const sourceTable = sourceBody?.closest("table");
    if (!sourceBody || !sourceTable) return;

    const sourceHeaders = [...sourceTable.querySelectorAll("thead th")];
    const removeLastHeader = options.removeLastColumn === true;
    const headers = removeLastHeader ? sourceHeaders.slice(0, -1) : sourceHeaders;
    if (!headers.length) return;

    const section = makeElement("section", "pdf-report-section");
    section.append(makeElement("h2", "pdf-report-section-title", options.title || getTableHeading(sourceBody)));

    const table = makeElement("table", "pdf-report-data-table");
    const thead = document.createElement("thead");
    const headerRow = document.createElement("tr");
    headerRow.append(makeElement("th", "", "NO."));
    headers.forEach((sourceHeader) => {
      headerRow.append(makeElement("th", "", sourceHeader.textContent.replace(/\s+/g, " ").trim()));
    });
    thead.append(headerRow);

    const tbody = document.createElement("tbody");
    const sourceRows = [...sourceBody.querySelectorAll("tr")]
      .filter((row) => !row.querySelector("td[colspan]") && row.children.length > 0);

    sourceRows.forEach((sourceRow, rowIndex) => {
      const cells = [...sourceRow.children];
      const selectedCells = removeLastHeader ? cells.slice(0, -1) : cells;
      const row = document.createElement("tr");
      row.append(makeElement("td", "", rowIndex + 1));
      selectedCells.slice(0, headers.length).forEach((sourceCell) => {
        // Ambil teks data saja; tombol, dropdown, dan elemen interaktif tidak dimasukkan ke dokumen.
        const cellText = sourceCell.textContent || "";
        row.append(makeElement("td", "", cellText.replace(/\s+/g, " ").trim() || "-"));
      });
      tbody.append(row);
    });

    if (!sourceRows.length) {
      const row = document.createElement("tr");
      row.append(makeElement("td", "pdf-report-empty", options.emptyText || "Tidak ada data pada periode ini."));
      row.firstElementChild.colSpan = headers.length + 1;
      tbody.append(row);
    }

    table.append(thead, tbody);
    section.append(table);
    root.append(section);
  };

  const addPaymentMethodTable = (root) => {
    const sourceItems = [...document.querySelectorAll(".owner-payment-method-grid > div")];
    if (!sourceItems.length) return;
    const section = makeElement("section", "pdf-report-section");
    section.append(makeElement("h2", "pdf-report-section-title", "Rincian Pembayaran Lunas"));
    const table = makeElement("table", "pdf-report-summary-table");
    const tbody = document.createElement("tbody");
    sourceItems.forEach((item) => {
      const row = document.createElement("tr");
      row.append(
        makeElement("th", "", item.querySelector("span")?.textContent?.trim() || "Metode"),
        makeElement("td", "", item.querySelector("strong")?.textContent?.trim() || "-")
      );
      tbody.append(row);
    });
    table.append(tbody);
    section.append(table);
    root.append(section);
  };

  const buildTransactionReport = (root) => {
    addSummaryTable(root, "Ringkasan Transaksi", [
      ["Total transaksi", "#owner-report-total-count"],
      ["Kendaraan shift pagi", "#owner-report-shift-morning"],
      ["Kendaraan shift malam", "#owner-report-shift-night"],
      ["Total pendapatan", "#owner-report-revenue"],
    ]);
    addPaymentMethodTable(root);
    addDataTable(root, "owner-report-table-body", {
      title: "Daftar Transaksi",
      removeLastColumn: true,
      emptyText: "Tidak ada transaksi pada periode yang dipilih.",
    });
  };

  const buildEmployeeReport = (root) => {
    addSummaryTable(root, "Ringkasan Karyawan", [
      ["Total karyawan", "#owner-employee-total"],
      ["Jumlah hadir", "#owner-employee-present"],
      ["Tidak hadir", "#owner-employee-absent"],
      ["Terlambat", "#owner-employee-late"],
    ]);
    addDataTable(root, "owner-attendance-body", {
      title: "Rekap Kehadiran",
      emptyText: "Tidak ada rekap kehadiran pada periode ini.",
    });
    addDataTable(root, "owner-attendance-detail-body", {
      title: "Rincian Kehadiran dan Bukti Jam Masuk/Keluar",
      emptyText: "Tidak ada rincian kehadiran pada periode ini.",
    });
    addCardSummaryTable(root, "Ringkasan Validasi Absensi", "#validation-summary");
    addDataTable(root, "validation-rows", {
      title: "Validasi Absensi oleh Owner",
      removeLastColumn: true,
      emptyText: "Tidak ada data validasi pada periode ini.",
    });
    addCardSummaryTable(root, "Ringkasan Penggajian", "#payroll-summary");
    addDataTable(root, "payroll-rows", {
      title: "Penggajian Harian",
      removeLastColumn: true,
      emptyText: "Tidak ada catatan penggajian pada periode ini.",
    });
  };

  const buildFinanceReport = (root) => {
    addSummaryTable(root, "Ringkasan Keuangan", [
      ["Total pemasukan", "#owner-finance-income"],
      ["Total pengeluaran", "#owner-finance-expense"],
      ["Saldo bersih", "#owner-finance-balance"],
      ["Jumlah transaksi lunas", "#owner-finance-count"],
    ]);
    addDataTable(root, "owner-income-body", {
      title: "Rincian Pemasukan",
      emptyText: "Tidak ada pemasukan pada periode ini.",
    });
    addDataTable(root, "owner-expense-body", {
      title: "Rincian Pengeluaran",
      emptyText: "Tidak ada pengeluaran pada periode ini.",
    });
  };

  const buildReport = () => {
    const root = createDocumentRoot();
    const title = reportTitles[reportType] || "Laporan WASHUP";
    const period = getPeriod();
    const now = new Date();
    addDocumentHeader(root, title, period, now);

    if (reportType === "transactions") buildTransactionReport(root);
    else if (reportType === "employees") buildEmployeeReport(root);
    else if (reportType === "finance") buildFinanceReport(root);

    root.append(makeElement("p", "pdf-report-footer", "Dokumen ini dihasilkan dari sistem WASHUP · Maju Bersama Car Wash 2."));
    return { root, title };
  };

  let previousTitle = document.title;
  button.addEventListener("click", () => {
    // Terapkan filter sebelum menyusun dokumen. Data tabel diambil setelah render selesai.
    if (reportType === "finance") document.querySelector("#owner-finance-apply")?.click();
    if (reportType === "employees") document.querySelector("#owner-employee-apply")?.click();

    const { title } = buildReport();
    previousTitle = document.title;
    document.title = `WASHUP - ${title}`;
    document.body.classList.add("owner-pdf-document-printing");
    requestAnimationFrame(() => window.print());
  });

  const finishPrint = () => {
    document.body.classList.remove("owner-pdf-document-printing");
    document.title = previousTitle;
    const root = document.getElementById("owner-pdf-document");
    if (root) root.replaceChildren();
  };

  window.addEventListener("afterprint", finishPrint);
})();
