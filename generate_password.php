
<?php

$admin_password = 'AdminRuangAman123';
$satgas_password = 'SatgasRuangAman123';

echo "Password Hash Admin: <br>";
echo password_hash($admin_password, PASSWORD_DEFAULT);

echo "<br><br>";

echo "Password Hash Satgas: <br>";
echo password_hash($satgas_password, PASSWORD_DEFAULT);

?>