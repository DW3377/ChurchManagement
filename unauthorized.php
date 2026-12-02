<?php
/**
 Group Members:
 Gabrielle Flash (2110225)
 Sidonie Mason (2103542)
 Danah Webber (2306184)
 Celine Goover (2102504)
 */

/**
 * Unauthorized Access Page
 * Shown when user tries to access a page they don't have permission for
 */

$page_title = "Unauthorized Access";
require_once('includes/header.php');
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card text-center">
                <div class="card-body py-5">
                    <i class="bi bi-shield-exclamation text-danger" style="font-size: 5rem;"></i>
                    <h2 class="mt-3">Access Denied</h2>
                    <p class="text-muted">
                        You don't have permission to access this page.
                    </p>
                    <p class="text-muted">
                        Your role: <strong><?php echo htmlspecialchars(getCurrentUserRole()); ?></strong>
                    </p>
                    <a href="dashboard.php" class="btn btn-primary mt-3">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/footer.php'); ?>
