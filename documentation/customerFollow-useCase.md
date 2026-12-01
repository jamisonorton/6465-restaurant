# User Restaurant Follow Management Use Cases

## UC-F1 Follow Restaurant

Actor: User

Goal: Allow the user to follow a restaurant they are interested in.

Preconditions:
- The user is logged into their account.
- The restaurant exists in the database.
- The user is able to view the restaurant profile.

Trigger:
- The user clicks the Follow Restaurant button.

Main flow:
1. The system displays the restaurant profile.
2. The user clicks the Follow Restaurant button.
3. The system validates the user and restaurant information.
4. The system checks if the user already follows the restaurant.
5. The system adds the follow record to the database.
6. The restaurant appears in the user's list of followed restaurants.

Alternative flows:
- Already following: The system prevents a duplicate follow record.
- Restaurant not found: The system displays an error message.
- User not logged in: The system redirects the user to the login page.
- Invalid request: The system rejects the request without changing the database.

Postcondition:
- The restaurant is saved to the user's list of followed restaurants.

Final submission behavior:
- The Follow button changes to an Unfollow button.
- The follow record is saved in the database.
- The restaurant appears in the user's followed restaurants list.

Related wireframes:
- Restaurant profile.

Related pages:
- Restaurant profile page.
- Customer profile page.


## UC-F2 View Followed Restaurants

Actor: User

Goal: Allow the user to view all restaurants they currently follow.

Preconditions:
- The user is logged into their account.
- The user is authorized to view their profile.

Trigger:
- The user opens their profile and views the followed restaurants section.

Main flow:
1. The system identifies the logged-in user.
2. The system retrieves the user's followed restaurants from the database.
3. The system displays the list of followed restaurants.
4. The user can select a restaurant to view its profile.

Alternative flows:
- No followed restaurants: The system displays a message indicating that the user is not following any restaurants.
- Database error: The system displays an error message.

Postcondition:
- The user is able to view their followed restaurants.
- No database values are changed.

Final submission behavior:
- The user can view their followed restaurants.
- The user can navigate to individual restaurant profiles.
- Only restaurants followed by the logged-in user are displayed.

Related wireframes:
- Customer profile.

Related pages:
- Customer profile page.
- Restaurant profile page.


## UC-F3 Unfollow Restaurant

Actor: User

Goal: Allow the user to remove a restaurant from their followed restaurants list.

Preconditions:
- The user is logged into their account.
- The user currently follows the restaurant.

Trigger:
- The user clicks the Unfollow Restaurant button.

Main flow:
1. The system identifies the logged-in user.
2. The system validates the submitted restaurant information.
3. The system verifies that the follow record belongs to the logged-in user.
4. The system removes the follow record from the database.
5. The system updates the user's followed restaurants list.

Alternative flows:
- Follow record not found: The system does not make any database changes.
- Unauthorized request: The system rejects the request.
- Removal fails: The system displays an error message and leaves the follow record unchanged.

Postcondition:
- The restaurant is removed from the user's followed restaurants list.
- Other users' followed restaurants remain unchanged.

Final submission behavior:
- The follow record is removed from the database.
- The Unfollow button changes back to a Follow button.
- The restaurant no longer appears in the user's followed restaurants list.
- The restaurant profile and its reviews remain unchanged.

Related wireframes:
- Restaurant profile.
- Customer profile.

Related pages:
- Restaurant profile page.
- Customer profile page.