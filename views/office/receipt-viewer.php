<link rel="stylesheet" href="/css/receipt.css?v=4">
<script defer src="/js/receipt.js?v=5"></script>
<dialog id="receipt-viewer" aria-labelledby="receipt-title">
  <div class="receipt-heading">
    <h2 id="receipt-title">Receipt</h2>
    <form method="dialog"><button autofocus>Close</button></form>
  </div>
  <p role="status"></p>
  <img hidden alt="Receipt photo">
  <a hidden download>Download PDF</a>
  <iframe hidden title="Receipt PDF"></iframe>
</dialog>
