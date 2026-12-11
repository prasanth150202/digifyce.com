<?php
session_start();
require_once __DIR__ . '/admin_bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . admin_login_url());
    exit;
}

$pageTitle = 'Lead Form Submissions';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $pdo = Database::getInstance();
    $stmt = $pdo->prepare("DELETE FROM lead_form_submissions WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    header('Location: lead_submissions.php?deleted=1');
    exit;
}

// Fetch all lead submissions
$pdo = Database::getInstance();
$stmt = $pdo->query("SELECT * FROM lead_form_submissions ORDER BY created_at DESC");
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$totalLeads = count($leads);
$todayLeads = count(array_filter($leads, function($lead) {
    return date('Y-m-d', strtotime($lead['created_at'])) === date('Y-m-d');
}));
$weekLeads = count(array_filter($leads, function($lead) {
    return strtotime($lead['created_at']) >= strtotime('-7 days');
}));
$qualifiedLeads = count(array_filter($leads, function($lead) {
    return !empty($lead['is_qualified']);
}));

$objectiveLabels = ['leads' => 'Leads', 'sales_website' => 'Sales (Website)'];
$businessTypeLabels = [
    'own_brand_manufacturer' => 'My own brand – I manufacture',
    'own_brand_third_party'  => 'My own brand – made by a third party',
    'retailer_reseller'      => 'Retailer / reseller of other brands',
    'wholesaler_b2b'         => 'Wholesaler / B2B supplier',
    'planning_to_launch'     => 'Planning to launch',
    'service_business'       => 'Service business',
    'pricing_calculator'     => 'Pricing calculator',
    // Legacy values from submissions made before the options changed
    'own_manufacturer'       => 'Own Manufacturer',
    'reseller_retailer'      => 'Reseller/Retailer',
    'wholesale'              => 'Wholesale',
];
$industryLabels = [
    'beauty_personal_care'    => 'Beauty & personal care',
    'food_beverage_fmcg'      => 'Food, beverages & packaged goods',
    'fashion_apparel_textile' => 'Fashion, apparel & textiles',
    'other_consumer_product'  => 'Other consumer product',
    'real_estate'             => 'Real estate',
    'saas_software'           => 'SaaS & software',
    'technology_services'     => 'Technology & IT services',
    'other_service'           => 'Other service',
    // Legacy values from submissions made before the options changed
    'fmcg'     => 'FMCG',
    'textile'  => 'Textile',
    'cosmetic' => 'Cosmetic',
    'others'   => 'Others',
];
$budgetLabels = ['50000' => '₹50,000', '1lakh' => '₹1 Lakh', 'above_1lakh' => 'Above ₹1 Lakh'];

include __DIR__ . '/../views/admin_header.php';
?>

<style>
    .lead-table th,
    .lead-table td {
        padding: 10px 12px;
        white-space: normal;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">
        <i class="fas fa-envelope me-2"></i>Lead Form Submissions
    </h1>
    <a href="<?= $appUrl ?>/leadform.php" target="_blank" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-external-link-alt me-2"></i>View Form
    </a>
</div>

<?php if (isset($_GET['deleted'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>Lead submission deleted successfully.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 text-uppercase mb-2">Total Leads</h6>
                        <h2 class="mb-0"><?= $totalLeads ?></h2>
                    </div>
                    <i class="fas fa-inbox fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 text-uppercase mb-2">Today</h6>
                        <h2 class="mb-0"><?= $todayLeads ?></h2>
                    </div>
                    <i class="fas fa-calendar-day fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 text-uppercase mb-2">Last 7 Days</h6>
                        <h2 class="mb-0"><?= $weekLeads ?></h2>
                    </div>
                    <i class="fas fa-chart-line fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 text-uppercase mb-2">Qualified</h6>
                        <h2 class="mb-0"><?= $qualifiedLeads ?></h2>
                    </div>
                    <i class="fas fa-star fa-2x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leads Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">All Submissions (<?= $totalLeads ?>)</h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($leads)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
            <p>No lead submissions yet.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 lead-table">
                <thead class="bg-light">
                    <tr>
                        <th>Date</th>
                        <th>Contact</th>
                        <th>Company / Type</th>
                        <th>Budget</th>
                        <th>Website</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leads as $lead): ?>
                    <tr>
                        <td class="text-muted small text-nowrap">
                            <?= date('M d, Y', strtotime($lead['created_at'])) ?><br>
                            <small><?= date('g:i A', strtotime($lead['created_at'])) ?></small>
                        </td>
                        <td>
                            <div class="fw-bold text-truncate" style="max-width: 220px;">
                                <?= htmlspecialchars($lead['full_name']) ?>
                                <?php if (($lead['status'] ?? 'submitted') === 'draft'): ?>
                                    <span class="badge bg-warning text-dark ms-1" title="Started an audit but never finished the form">Draft</span>
                                <?php endif; ?>
                                <?php if (!empty($lead['crm_skipped'])): ?>
                                    <span class="badge bg-secondary ms-1" title="Budget ₹50,000 or business is Planning to launch / Service business - finished the form early and was not sent to the CRM">Not sent to CRM</span>
                                <?php endif; ?>
                                <?php if (!empty($lead['is_qualified'])): ?>
                                    <span class="badge bg-warning text-dark ms-1" title="<?= htmlspecialchars($objectiveLabels[$lead['main_objective']] ?? $lead['main_objective'] ?? '') ?>"><i class="fas fa-star me-1"></i>Qualified</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-truncate" style="max-width: 220px;">
                                <a href="mailto:<?= htmlspecialchars($lead['email']) ?>"><?= htmlspecialchars($lead['email']) ?></a>
                            </div>
                            <?php if ($lead['phone']): ?>
                                <div class="small text-muted">
                                    <a class="text-muted" href="tel:<?= htmlspecialchars($lead['phone']) ?>"><?= htmlspecialchars($lead['phone']) ?></a>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 180px;"><?= $lead['company'] ? htmlspecialchars($lead['company']) : '<span class="text-muted">-</span>' ?></div>
                            <?php if (!empty($lead['business_type'])): ?>
                                <div class="small text-muted text-truncate" style="max-width: 180px;"><?= htmlspecialchars($businessTypeLabels[$lead['business_type']] ?? $lead['business_type']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($lead['budget']): ?>
                                <span class="badge bg-success"><?= htmlspecialchars($budgetLabels[$lead['budget']] ?? $lead['budget']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($lead['website'])): ?>
                                <a class="text-truncate d-inline-block" style="max-width: 160px;" href="<?= htmlspecialchars($lead['website']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($lead['website']) ?></a>
                            <?php elseif (($lead['has_website'] ?? null) === 'no'): ?>
                                <span class="text-muted">No website</span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary"
                                    onclick="viewLead(<?= htmlspecialchars(json_encode($lead)) ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="?action=delete&id=<?= $lead['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Delete this lead submission?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Lead Modal -->
<div class="modal fade" id="viewLeadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Lead Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Full Name</label>
                        <p class="fw-bold" id="modal-name"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Email</label>
                        <p id="modal-email"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Phone</label>
                        <p id="modal-phone"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Company</label>
                        <p id="modal-company"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Main Objective</label>
                        <p id="modal-objective"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Qualified</label>
                        <p id="modal-qualified"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Business Type</label>
                        <p id="modal-business-type"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Industry</label>
                        <p id="modal-industry"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Budget</label>
                        <p id="modal-budget"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Runs Paid Ads?</label>
                        <p id="modal-has-ads"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Monthly Ad Spend</label>
                        <p id="modal-ad-spend"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Current ROAS</label>
                        <p id="modal-roas"></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Has Website?</label>
                        <p id="modal-has-website"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Website</label>
                        <p id="modal-website"></p>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Message</label>
                    <p class="border p-3 bg-light" id="modal-message" style="white-space: pre-line;"></p>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="text-muted small">IP Address</label>
                        <p id="modal-ip"></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Submitted At</label>
                        <p id="modal-date"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
const objectiveLabels = <?= json_encode($objectiveLabels) ?>;
const businessTypeLabels = <?= json_encode($businessTypeLabels) ?>;
const industryLabels = <?= json_encode($industryLabels) ?>;
const budgetLabels = <?= json_encode($budgetLabels) ?>;

function viewLead(lead) {
    document.getElementById('modal-name').textContent = lead.full_name;
    document.getElementById('modal-email').textContent = lead.email;
    document.getElementById('modal-phone').textContent = lead.phone || '-';
    document.getElementById('modal-company').textContent = lead.company || '-';
    document.getElementById('modal-objective').textContent = objectiveLabels[lead.main_objective] || lead.main_objective || '-';
    document.getElementById('modal-qualified').innerHTML = (lead.is_qualified == 1)
        ? '<span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i>Qualified</span>'
        : '<span class="badge bg-secondary">No</span>';
    document.getElementById('modal-business-type').textContent = businessTypeLabels[lead.business_type] || lead.business_type || '-';
    var industryText = industryLabels[lead.industry] || lead.industry || '-';
    if (lead.industry_other) industryText += ': ' + lead.industry_other;
    document.getElementById('modal-industry').textContent = industryText;
    document.getElementById('modal-budget').textContent = budgetLabels[lead.budget] || lead.budget || '-';
    document.getElementById('modal-has-ads').textContent = lead.has_ads ? (lead.has_ads === 'yes' ? 'Yes' : 'No') : '-';
    document.getElementById('modal-ad-spend').textContent = lead.ad_spend || '-';
    document.getElementById('modal-roas').textContent = lead.roas || '-';
    document.getElementById('modal-has-website').textContent = lead.has_website ? (lead.has_website === 'yes' ? 'Yes' : 'No') : '-';
    var websiteEl = document.getElementById('modal-website');
    websiteEl.innerHTML = '';
    if (lead.website && /^https?:\/\//i.test(lead.website)) {
        // Lead-typed free text, not URL-validated on input - only link it
        // when it's actually http(s), never render e.g. a javascript: URI as a link.
        var websiteLink = document.createElement('a');
        websiteLink.href = lead.website;
        websiteLink.target = '_blank';
        websiteLink.rel = 'noopener';
        websiteLink.textContent = lead.website;
        websiteEl.appendChild(websiteLink);
    } else {
        websiteEl.textContent = lead.website || '-';
    }
    document.getElementById('modal-message').textContent = lead.message;
    document.getElementById('modal-ip').textContent = lead.ip_address || '-';
    document.getElementById('modal-date').textContent = new Date(lead.created_at).toLocaleString();
    
    new bootstrap.Modal(document.getElementById('viewLeadModal')).show();
}
</script>

<?php include __DIR__ . '/../views/admin_footer.php'; ?>
