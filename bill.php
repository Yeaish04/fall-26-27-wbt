
<?php

// Task 1: Customer information
$customer = "Rahim Uddin";
$phone = "01915537111";
$table = 7;

// Task 2: Associative array
$items = [
    "Biriyani" => 150,
    "Khichuri" => 90,
    "Singara" => 10,
    "Cold Coffee" => 50,
    "Tea" => 15
];

// Task 4: Calculate total
function total(array $items): float
{
    $sum = 0;

    foreach ($items as $price) {
        $sum += $price;
    }

    return $sum;
}

// Task 5: Discount calculation
function discountRate(float $total): float
{
    if ($total >= 500) {
        $rate = 0.10;
    } elseif ($total >= 300) {
        $rate = 0.05;
    } else {
        $rate = 0;
    }

    return $rate;
}

$billTotal = total($items);
$rate = discountRate($billTotal);
$discount = $billTotal * $rate;
$payable = $billTotal - $discount;

?>

<!DOCTYPE html>
<html>
<head>
    <title>Canteen Bill</title>
</head>
<body>

<h2>Canteen Bill</h2>

<h3>
    Customer: <?php echo $customer; ?><br>
    Phone: <?php echo $phone; ?><br>
    Table: <?php echo $table; ?>
</h3>

<table border="1" cellpadding="10">
    <tr>
        <th>Food Item</th>
        <th>Price (Tk)</th>
    </tr>

    <?php foreach ($items as $item => $price) { ?>
        <tr>
            <td><?php echo $item; ?></td>
            <td><?php echo $price; ?></td>
        </tr>
    <?php } ?>

</table>

<h3>Total: <?php echo $billTotal; ?> Tk</h3>

<h3>Discount: <?php echo $discount; ?> Tk</h3>

<h3>Amount to Pay: <?php echo $payable; ?> Tk</h3>

</body>
</html>
