<?php
require 'config.php';
require 'database.php';

$db = new Database();

// Update all virtual_cards that have movie_id = 2 to also have plan_id = 5,
// OR just update the ones between May 20 and May 30.
// Let's update all cards that have movie_id = 2 to plan_id = 5 and movie_id = 0,
// because the user wants them to be the "Mounamoli package" (plan_id = 5).

$sql = "UPDATE virtual_cards 
        SET plan_id = 5, movie_id = 0 
        WHERE (created_at BETWEEN '2026-05-20 00:00:00' AND '2026-05-30 23:59:59')
        AND (movie_id = 2 OR plan_id = 5)";

$db->execute($sql);

$affected = $db->query("SELECT COUNT(*) as cnt FROM virtual_cards WHERE plan_id = 5 AND (created_at BETWEEN '2026-05-20 00:00:00' AND '2026-05-30 23:59:59')");
echo "Updated cards count: " . $affected[0]['cnt'];
?>
