<?php
// includes/purposes.php
// The purposes of a certificate request, shared by the New Request and Edit Request pages.

// The purposes offered for each certificate type (by type name). "Others" is added to every list
// and is the only choice where the resident types the purpose.
$purpose_presets = [
    'Barangay Clearance' => [
        'Employment', 'Business permit', 'Police clearance', 'Loan application',
        'Travel or abroad', 'ID application',
    ],
    'Certificate of Residency' => [
        'School enrollment', 'Voter registration', 'Bank account opening',
        'Employment', 'Passport or visa application', 'Proof of address',
    ],
    'Certificate of Indigency' => [
        'Scholarship application', 'PhilHealth requirement', 'Medical assistance',
        'Legal assistance', 'Burial assistance', 'Financial assistance',
    ],
];
const PURPOSE_OTHER = 'Others';

// The list for one type name; a type that is not listed above only gets "Others"
function purposes_for(array $presets, string $type_name): array
{
    return array_merge($presets[$type_name] ?? [], [PURPOSE_OTHER]);
}
