# User Review Management Use Cases

## UC-M1 Create Review

Actor: User

Goal: Add a new review linked to a specific menu item.

Preconditions:
- The user is authorized to view the list of restaurants, restaurant profiles and menu items for restaurants.
- The parent restaurant profile exists.
- The user has opened the review section for a specific menu item.

Trigger:
- The user clicks the Add Review button.

Main flow:
1. The system displays an empty review add form. 
2. The user selects a rating from the drop down and writes review text.
3. The administrator selects Add Review.
4. The system validates the entered information.
5. The system adds the new review to the database and displays the new review in the list of reviews for the particular menu item. 

Alternative flows:
- Missing required information: The system identifies the missing fields (e.g., Rating, Review) and prompts the administrator to complete them.
- Invalid review length: The system alerts the user if they try to submit a review longer than 150 characters and does not submit the request.
- Cancel: The user returns to the restaurant's menu list without creating a review.

Postcondition:
- A new review will appear in the list of reviews for the relevant menu item.

Final submission behavior:
- The form displays the proposed fields and uses browser validation for required inputs.
- Submitting a valid form displays: "Your review was sucessfully submitted!"
- Database record is created.
- Cancel returns to the menu item directory.

Related wireframe:
- 

Related page:
- menu/review-add.php

## UC-M2 View Reviews

Actor: User

Goal: User is able to view all restaurant reiews they've ever done on their profile page.

Preconditions:
- The user is able to view their profile page that contains their account information and also a list of the reviews they've made.
- The list of reviews exists in the reviews database.

Trigger:
- The user clicks on the My Profile buttong that appears in the top right corner after successful login.

Main flow:
1. The system displays the user's profile including the list of reviews that have be submitted by that user for all restaurants.

Alternative flows:
- No reviews exist: The system displays a message indicating no reviews have been created.
- Menu item not found: The system displays an error message and a link back to the menu directory.
- Edit item: The user selects Edit Item to begin UC-M3.
- Delete review: The administrator selects Delete to begin UC-M4.

Postcondition:
- The user is able to view the list of all reviews they have submitted.
- No database values are changed.

Final submission prototype behavior:
- User is able to click My Profile button to see their profile as well as a list of the reviews they have submitted for all restaurants. 
- User is still able to navigate to the home page and restaurant listing.

Related wireframes:
- 

Related pages:

- customer/customer_profile

## UC-M3 Edit Reviews

Actor: User

Goal: User is able to edit a review that they previously submitted.

Preconditions:

- The user is authorized to submit reviews.
- The user is able to see the list of their reviews when they view their profile.

Trigger:
- The clicks the edit button next to their review.

Main flow:
1. The system brings the user to the review edit page.
2. The user can make changes to their previously submitted review.
3. The user clicks the submit button to save the changes. 
4. The inputs are validated.
5. The system writes changes to the database which will overwrite the previous review information.
6. The system presents a message to the user confirming successful submission.

Alternative flows:
- Missing required information: The system flags missing or invalid information and asks the user to make the correction. Change is not written to the database.
- Cancel: The user is able to cancel the edit and return back to their profile page. 

Postcondition:
- The review record contains the validated changes.
- If reviews were edited, updated sentiment aggregation scores reflect the changes.
- Other users are able to see the edited review if they look at the reviews for that particular menu item.
- If canceled, the item details remain unchanged.

Final Submission behavior:
- The edit form is prefilled with the information that was previously entered by the user.
- Submitting a valid form displays: "Changes have been successfully submitted"
- Cancel returns to the user profile page.

Related wireframe:
- 

Related page:
- menu/review-edit.php

## UC-M4 Delete User Review

Actor: User

Goal: Remove a review that was submitted by the user.

Preconditions:
- The user is authorized to view their profle page.
- The list of submitted reviews appears on the user' profile page.

Trigger:
- The user clicks the remove button next to their review.

Main flow:
1. The system prompts the administrator to confirm the deletion action.
2. The user clicks confirm.
3. The system removed the review record from the database therefore removing it from the user's list of reviews and also the list of reviews under that particular menu item. 
4. The system confirms success and returns the user back to their profile page.

Alternative flows:
- Cancel confirmation: The review remains and is not deleted. The user is returned to their profile page.
- Removal fails: The system displays an error notification and leaves the item active.

Postcondition:
- The review is removed from the list of review the user sees on their profile page.
- The review is removed from the list of reviews all users see when they click on the particular menu item.

Final Submission behavior:
- Deleting a review removed it from the database.
- Review will no longer show in the list of reviews in the user profile nor will it show in the list of reviews for the particular menu item.
- User cannot delete a review without confirming. 

Related wireframes:
- 


Related page:
- menu/review-delete.php