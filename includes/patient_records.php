<?php
declare(strict_types=1);

const PATIENT_NAME_MAX_LENGTH = 80;

// The archive audit event is also the persistent marker for removal from the active list.
const PATIENT_NOT_ARCHIVED = "NOT EXISTS (
    SELECT 1 FROM audit_logs AS archive
    WHERE archive.entity_type = 'patient' AND archive.entity_id = p.id
      AND archive.action = 'patient.archived'
)";

function patient_details_from_post(): array
{
    return [
        'first_name' => post_string('first_name', PATIENT_NAME_MAX_LENGTH + 1),
        'last_name' => post_string('last_name', PATIENT_NAME_MAX_LENGTH + 1),
        'email' => strtolower(post_string('email', 190)),
        'phone' => post_string('phone', 30),
        'birth_date' => post_string('birth_date', 10),
        'address' => post_string('address', 255),
    ];
}

function patient_details_errors(array $details): array
{
    $errors = [];
    if ($details['first_name'] === '' || $details['last_name'] === '' || $details['phone'] === '') {
        $errors[] = 'First name, last name and phone are required.';
    }
    if (mb_strlen($details['first_name']) > PATIENT_NAME_MAX_LENGTH
        || mb_strlen($details['last_name']) > PATIENT_NAME_MAX_LENGTH) {
        $errors[] = 'First and last names can each be at most ' . PATIENT_NAME_MAX_LENGTH . ' characters.';
    }
    if ($details['email'] !== '' && !filter_var($details['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($details['birth_date'] !== '' && !valid_date($details['birth_date'])) {
        $errors[] = 'Enter a valid birth date.';
    }
    return $errors;
}

function patient_details_values(array $details): array
{
    return [
        $details['first_name'], $details['last_name'], $details['email'] ?: null,
        $details['phone'], $details['birth_date'] ?: null, $details['address'] ?: null,
    ];
}

function lock_active_patient(PDO $pdo, int $patientId): bool
{
    $lock = $pdo->prepare('SELECT id FROM patients WHERE id = ? FOR UPDATE');
    $lock->execute([$patientId]);
    if (!$lock->fetchColumn()) return false;

    $archive = $pdo->prepare(
        "SELECT id FROM audit_logs WHERE entity_type = 'patient' AND entity_id = ?
         AND action = 'patient.archived' LIMIT 1 FOR UPDATE"
    );
    $archive->execute([$patientId]);
    return $archive->fetchColumn() === false;
}

function render_patient_fields(array $values): void
{
    ?>
    <label>First name (max <?=PATIENT_NAME_MAX_LENGTH?> characters)<input name="first_name" maxlength="<?=PATIENT_NAME_MAX_LENGTH?>" required value="<?=e($values['first_name'] ?? '')?>"></label>
    <label>Last name (max <?=PATIENT_NAME_MAX_LENGTH?> characters)<input name="last_name" maxlength="<?=PATIENT_NAME_MAX_LENGTH?>" required value="<?=e($values['last_name'] ?? '')?>"></label>
    <label>Email (optional)<input type="email" name="email" maxlength="190" value="<?=e($values['email'] ?? '')?>"></label>
    <label>Phone<input name="phone" maxlength="30" required value="<?=e($values['phone'] ?? '')?>"></label>
    <label>Birth date<input type="date" name="birth_date" value="<?=e($values['birth_date'] ?? '')?>"></label>
    <label class="full">Address<input name="address" maxlength="255" value="<?=e($values['address'] ?? '')?>"></label>
    <?php
}
