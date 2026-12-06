<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}
$errors = [];
$sent = false;
$fields = ['first_name' => '', 'last_name' => '', 'company' => '', 'email' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $key => $_) {
        $fields[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!hash_equals($_SESSION['contact_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your form session expired. Refresh the page and try again.';
    }
    // Honeypot field: bots often fill hidden inputs.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        $errors[] = 'Unable to process this submission.';
    }
    if (($_POST['privacy'] ?? '') !== 'accepted') {
        $errors[] = 'Please accept the contact data-use notice before submitting.';
    }
    if ($fields['first_name'] === '' || mb_strlen($fields['first_name']) > 80) {
        $errors[] = 'Enter a first name (up to 80 characters).';
    }
    if ($fields['last_name'] === '' || mb_strlen($fields['last_name']) > 80) {
        $errors[] = 'Enter a last name (up to 80 characters).';
    }
    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($fields['email']) > 254) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($fields['company'] !== '' && mb_strlen($fields['company']) > 160) {
        $errors[] = 'Company name must be 160 characters or fewer.';
    }
    if ($fields['message'] === '' || mb_strlen($fields['message']) < 10 || mb_strlen($fields['message']) > 5000) {
        $errors[] = 'Message must contain between 10 and 5,000 characters.';
    }

    $lastSubmission = (int) ($_SESSION['last_contact_submission'] ?? 0);
    if (time() - $lastSubmission < 30) {
        $errors[] = 'Please wait 30 seconds before sending another message.';
    }

    if (!$errors) {
        try {
            $db = database_connection();
            $statement = $db->prepare(
                'INSERT INTO contact_messages (first_name, last_name, company, email, message)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->bind_param(
                'sssss',
                $fields['first_name'],
                $fields['last_name'],
                $fields['company'],
                $fields['email'],
                $fields['message']
            );
            $statement->execute();
            $_SESSION['last_contact_submission'] = time();
            $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
            $sent = true;
            foreach ($fields as $key => $_) {
                $fields[$key] = '';
            }
        } catch (Throwable $exception) {
            $errors[] = 'Your message could not be saved. Please try again later.';
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact | Metapherine</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold text-primary" href="index.html">METAPHERINE</a>
    <div class="navbar-nav ms-auto">
      <a class="nav-link" href="index.html">Home</a>
      <a class="nav-link" href="about.html">About</a>
      <a class="nav-link" href="products.html">Products</a>
      <a class="nav-link active" href="contact.php">Contact</a>
    </div>
  </div>
</nav>
<main class="container py-5">
  <div class="row g-5 justify-content-center">
    <section class="col-lg-5">
      <h1 class="display-6 fw-bold">Contact Metapherine</h1>
      <p class="text-secondary">Have a question or want to collaborate? Send us a message.</p>
      <p><i class="fa-solid fa-envelope me-2"></i>metapherine@gmail.com</p>
    </section>
    <section class="col-lg-6">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <?php if ($sent): ?>
            <div class="alert alert-success" role="status">Your message was saved successfully.</div>
          <?php endif; ?>
          <?php if ($errors): ?>
            <div class="alert alert-danger" role="alert">
              <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>
          <form method="post" action="contact.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['contact_csrf']) ?>">
            <div class="position-absolute" style="left:-10000px" aria-hidden="true">
              <label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="first_name">First name</label>
                <input class="form-control" id="first_name" name="first_name" maxlength="80" required value="<?= e($fields['first_name']) ?>">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="last_name">Last name</label>
                <input class="form-control" id="last_name" name="last_name" maxlength="80" required value="<?= e($fields['last_name']) ?>">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="company">Company (optional)</label>
              <input class="form-control" id="company" name="company" maxlength="160" value="<?= e($fields['company']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" type="email" id="email" name="email" maxlength="254" required value="<?= e($fields['email']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label" for="message">Message</label>
              <textarea class="form-control" id="message" name="message" rows="5" minlength="10" maxlength="5000" required><?= e($fields['message']) ?></textarea>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="privacy" name="privacy" value="accepted" required>
              <label class="form-check-label" for="privacy">I agree to the contact information being used to respond to this enquiry.</label>
            </div>
            <button class="btn btn-primary w-100" type="submit">Send message</button>
          </form>
        </div>
      </div>
    </section>
  </div>
</main>
</body>
</html>
