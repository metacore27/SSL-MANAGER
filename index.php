<?php
$domainsFile = 'domains.json';

function sanitize_domain($domain) {
    $domain = trim($domain);
    // If the domain doesn't have a scheme, prepend one to help parse_url
    if (strpos($domain, '://') === false) {
        $domain = 'https://' . $domain;
    }
    return parse_url($domain, PHP_URL_HOST);
}

if (!file_exists($domainsFile)) file_put_contents($domainsFile, json_encode([]));

$domains = json_decode(file_get_contents($domainsFile), true);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_domains'])) {
        $new_domains = explode("\n", $_POST['domains']);
        foreach ($new_domains as $d) {
            $d = sanitize_domain($d);
            if ($d && !in_array($d, $domains)) $domains[] = $d;
        }
    } elseif (isset($_POST['delete_domain'])) {
        $delete_domain = $_POST['domain'];
        $domains = array_filter($domains, fn($d) => $d !== $delete_domain);
    } elseif (isset($_POST['upload_csv']) && isset($_FILES['csv_file'])) {
        $csv = file($_FILES['csv_file']['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($csv as $line) {
            $d = sanitize_domain($line);
            if ($d && !in_array($d, $domains)) $domains[] = $d;
        }
    }
    file_put_contents($domainsFile, json_encode(array_values($domains)));
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SSL Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<!-- Alpine.js for dropdowns/collapsible sections -->
<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 p-6 font-sans antialiased">
<div class="container mx-auto p-4 md:p-8">
  <div class="text-center mb-8">
    <h1 class="text-4xl font-extrabold text-gray-800">SSL Certificate Monitor</h1>
    <p class="text-lg text-gray-600 mt-2">Track the expiration of your domain certificates</p>
  </div>

  <!-- Domain Table -->
  <div class="bg-white shadow-md rounded-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-4">
      <h2 class="text-2xl font-semibold text-gray-700">Monitored Domains</h2>
      <p class="text-gray-600 text-sm">
        Status Key:
        <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full bg-green-200 text-green-800">Safe (&gt; 30 days)</span>
        <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full bg-yellow-200 text-yellow-800">Warning (11-30 days)</span>
        <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full bg-red-200 text-red-800">Danger (&le; 10 days)</span>
      </p>
    </div>
    <div class="overflow-x-auto">
      <table id="domainTable" class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Domain Name</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Left</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php if (empty($domains)): ?>
            <tr>
              <td colspan="6" class="px-6 py-10 text-center text-gray-500">No domains added yet. Use the forms below to add some!</td>
            </tr>
          <?php endif; ?>
          <?php foreach($domains as $domain): ?>
            <tr id="row-<?= htmlspecialchars($domain) ?>">
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($domain) ?></td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" colspan="5">
                <div class="flex items-center">
                  <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <span>Loading...</span>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Domain Input Forms -->
  <div class="bg-white shadow-md rounded-lg p-6 mt-8">
    <h2 class="text-2xl font-semibold text-gray-700 mb-4">Add or Upload Domains</h2>
    <form action="index.php" method="POST" class="mb-6 pb-6 border-b border-gray-200">
      <label for="domains" class="block text-gray-700 text-sm font-bold mb-2">Enter Domains (one per line)</label>
      <textarea class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="domains" name="domains" rows="4" placeholder="google.com&#10;github.com"></textarea>
      <button type="submit" name="add_domains" class="mt-4 w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">Add Domains</button>
    </form>
    <form action="index.php" method="POST" enctype="multipart/form-data">
      <label for="csv_file" class="block text-gray-700 text-sm font-bold mb-2">Or Upload Domains from CSV</label>
      <div class="flex items-center justify-between">
        <input type="file" name="csv_file" id="csv_file" accept=".csv" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"/>
        <button type="submit" name="upload_csv" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline ml-4 whitespace-nowrap">Upload CSV</button>
      </div>
    </form>
  </div>
</div>

<script>
const domains = <?= json_encode($domains) ?>;

async function fetchSSL(domain) {
  try {
    const res = await fetch(`ssl_fetch.php?domain=${encodeURIComponent(domain)}`);
    if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
    const data = await res.json();
    if (data.error) throw new Error(data.error);
    return data;
  } catch(e) {
    return {domain, error: e.message};
  }
}

function renderRow(row, data) {
    const statusColors = { 'green': 'bg-green-100 text-green-800', 'yellow': 'bg-yellow-100 text-yellow-800', 'red': 'bg-red-100 text-red-800' };
    const progressColors = { 'green': 'bg-green-500', 'yellow': 'bg-yellow-500', 'red': 'bg-red-500' };
    const altNamesHtml = data.alt_names && data.alt_names.length > 0 ? data.alt_names.join(', ') : 'None';

    let newCells = `
      <td class="px-6 py-4 whitespace-nowrap text-sm">
        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusColors[data.status_color] || 'bg-gray-100 text-gray-800'}">Active</span>
      </td>
      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${data.days_left}</td>
      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
        <div class="w-24 bg-gray-200 rounded-full h-2"><div class="h-2 rounded-full ${progressColors[data.status_color] || 'bg-gray-500'}" style="width: ${data.progress}%;"></div></div>
      </td>
      <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
        <div x-data="{ open: false }" class="relative inline-block text-left">
          <button @click="open = !open" class="text-blue-600 hover:text-blue-900 text-sm">Details</button>
          <div x-show="open" @click.away="open = false" x-transition class="origin-top-right absolute right-0 mt-2 w-64 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-10 p-3 text-xs text-left">
            <p><strong>Issued To:</strong> ${data.common_name}</p>
            <p><strong>Issued On:</strong> ${data.issue_date}</p>
            <p><strong>Expires On:</strong> ${data.expires}</p>
            <p class="break-all"><strong>Alt Names:</strong> ${altNamesHtml}</p>
          </div>
        </div>
      </td>
      <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
        <form method="POST" onsubmit="return confirm('Are you sure you want to delete ${data.domain}?');" class="inline-block">
          <input type="hidden" name="domain" value="${data.domain}">
          <button name="delete_domain" type="submit" class="text-red-600 hover:text-red-900">Remove</button>
        </form>
      </td>
    `;
    row.innerHTML = `<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${data.domain}</td>` + newCells;
}

function renderErrorRow(row, domain, errorMsg) {
    row.innerHTML = `
      <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${domain}</td>
      <td class="px-6 py-4 whitespace-nowrap text-sm" colspan="4">
        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Error</span>
        <span class="text-red-700 ml-2 text-xs">${errorMsg}</span>
      </td>
      <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
        <form method="POST" onsubmit="return confirm('Are you sure you want to delete ${domain}?');" class="inline-block">
          <input type="hidden" name="domain" value="${domain}">
          <button name="delete_domain" type="submit" class="text-red-600 hover:text-red-900">Remove</button>
        </form>
      </td>
    `;
}

domains.forEach(async (domain) => {
  const row = document.getElementById(`row-${domain}`);
  if (!row) return;

  const data = await fetchSSL(domain);
  if (data.error) {
    renderErrorRow(row, domain, data.error);
  } else {
    renderRow(row, data);
  }
});
</script>
</body>
</html>
