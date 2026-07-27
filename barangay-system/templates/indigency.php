<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: Tahoma, Arial, sans-serif;
    background: #fff;
    color: #000;
}

/* Letter 8.5 × 11 in */
.page {
    position: relative;
    width: 8.5in;
    min-height: 11in;
    margin: 0 auto;
    padding: 0.4in 0.6in 0.4in 0.6in;
    background: #fff;
}

/* ── Header table ─── */
.header-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 2px;
}
.header-table td { vertical-align: middle; padding: 0; }
.header-logo-left  { width: 1.1in; text-align: left; }
.header-logo-right { width: 1.4in; text-align: right; }
.header-logo-left img  { width: 1.0in; height: 1.0in; object-fit: contain; }
.header-logo-right img { width: 1.3in; height: 1.2in; object-fit: contain; }

.header-center { text-align: center; line-height: 1.3; }
.header-center .line1 { font-size: 13pt; font-weight: bold; }
.header-center .line2 { font-size: 13pt; font-weight: bold; }
.header-center .line3 { font-size: 15pt; font-weight: bold; }
.header-center .line4 { font-size: 14pt; font-weight: bold; }
.header-center .line5 { font-size: 13pt; font-weight: normal; }

/* ── Title ─── */
.cert-title {
    text-align: center;
    font-size: 36pt;
    font-weight: bold;
    margin: 12px 0 10px 0;
    font-family: Tahoma, Arial, sans-serif;
}

/* ── Year in top-right ─── */
.cert-year {
    position: absolute;
    top: 0.38in;
    right: 0.6in;
    font-size: 12pt;
    font-weight: bold;
}

/* ── Body ─── */
.body-text { font-size: 12pt; line-height: 1.6; }
.salutation { font-weight: bold; margin-bottom: 8px; margin-top: 4px; }
.para {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 8px;
    font-size: 12pt;
    font-weight: bold;
}

/* ── Signature row: left = secretary attestation, right = captain ─── */
.signature-row {
    margin-top: 32px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
}
.sig-left  { width: 2.8in; }
.sig-right { width: 2.8in; text-align: center; }

.attest-by    { font-size: 10pt; margin-bottom: 4px; }
.attest-name  { font-size: 12pt; font-weight: bold; border-top: 1px solid #000; padding-top: 3px; }
.attest-title { font-size: 11pt; }

.sig-img { display: block; margin: 0 auto 2px; max-height: 0.55in; max-width: 2.2in; object-fit: contain; }
.sig-name  { font-size: 12pt; font-weight: bold; border-top: 1px solid #000; padding-top: 3px; }
.sig-title { font-size: 12pt; }

@media print {
    body { background: #fff !important; }
    .page { width: 8.5in !important; min-height: 11in !important; padding: 0.4in 0.6in !important; box-shadow: none !important; }
}
@page { size: letter portrait; margin: 0; }
</style>
</head>
<body>
<div class="page">

  <div class="cert-year">{{CERT_YEAR}}</div>

  <!-- Header -->
  <table class="header-table">
    <tr>
      <td class="header-logo-left">{{BARANGAY_LOGO}}</td>
      <td class="header-center">
        <div class="line1">Republic of the Philippines</div>
        <div class="line2">Province of Zambales</div>
        <div class="line3">Municipality of Subic</div>
        <div class="line4">BARANGAY ASINAN POBLACION</div>
        <div class="line5">OFFICE OF THE PUNONG BARANGAY</div>
      </td>
      <td class="header-logo-right">{{BAGONG_PILIPINAS_LOGO}}</td>
    </tr>
  </table>

  <!-- Title -->
  <div class="cert-title">BARANGAY INDIGENCY</div>

  <!-- Body -->
  <div class="body-text">
    <p class="salutation">TO WHOM IT MAY CONCERN,</p>

    <p class="para">
      This is to certify that <strong>{{FULL_NAME}}</strong>, of legal age, a bonafide
      resident of <strong>{{ADDRESS}}</strong> is an indigent and has no regular income.
    </p>

    <p class="para">
      This certification is issued upon request of the abovementioned name for
      {{PURPOSE}}.
    </p>

    <p class="para">
      IN WITNESS WHEREOF, I have here unto set my hand and affixed the official seal of
      this office, and issued this presents in the Municipality of Subic, Province of
      Zambales this {{DATE_DAY}}{{DATE_SUFFIX}} day of {{DATE_MONTH}}, {{DATE_YEAR}}.
    </p>
  </div>

  <!-- Signatures: Attested by (left) | Punong Barangay (right) -->
  <div class="signature-row">
    <div class="sig-left">
      <div class="attest-by">Attested by:</div>
      <div class="attest-name">{{SECRETARY_NAME}}</div>
      <div class="attest-title">Barangay Secretary</div>
    </div>
    <div class="sig-right">
      {{CHAIRMAN_SIGNATURE}}
      <div class="sig-name">{{CAPTAIN_NAME}}</div>
      <div class="sig-title">Punong Barangay</div>
    </div>
  </div>

</div>
</body>
</html>
