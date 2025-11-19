1.  require_login() is a function that's used a whole lot across the switch statement in the index.php page that's there so we can't display any pages to anybody who isn't a user as well as correlating the cart and whatever other information we might need to display to that specific user. It runs as soon as somebody loads the page and will direct them to a login view where they can either login or register a user in our database. It enforces a seperation of concerns because we don't have to be worried about displaying somebody else's cart to another user and other user related information like that.


2.  When someone first accesses the page they are greeted with a login page where they can enter a username and password or they can follow the highlighted link to register for an account within our database. The login_form.php page within the partials folder is responsible for the case that displays all of the text and the create account button which will redirect the user to the records-list.php page. The login case within the index.php page is responsible for the logic on the login page where it contains some error checking if the user gets any of their info wrong and links to the records-list.php view. The user_id and full_name session variables are set after a successful login.


3.  When you click add to cart the record_id number gets stored within the $_SESSION['cart']. Line 29 and 30 in the records-list.php page are the actions that add whatever record into the cart when you click the submit button. An integer from the record_id is what is being stored in the cart.


4.  $records_in_cart comes from line 176 in the index.php page. We need the records_by_ids() because we want the user to actually see what album their buying instead of just showing them some useless number, at least to them. The number is useful for us because we can use it to display all of the information like the title and price of the album to the user with the records_by_ids() function.


5.  The checkout case from the index.php page is executed and it displays the checkout_success.php page. The "if ($cart_ids) {
        foreach ($cart_ids as $rid) {
            purchase_create((int)$_SESSION['user_id'], (int)$rid);
        }
        $_SESSION['cart'] = [];
    }"
is the loop that is executed. The purchase_create() function is what writes all of the desired records into the purchases table within our database. 
