@local @local_redirectafterlogin
Feature: Cohort rules decide where members land
  In order to send each group of users to its own starting page
  As an administrator
  I need cohort rules for the page after login and the home page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "cohorts" exist:
      | name    | idnumber |
      | Interns | interns  |
    And the following "cohort members" exist:
      | user     | cohort  |
      | student1 | interns |

  Scenario: A cohort's page after login is opened once, right after login
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Cohort rules" in site administration
    And I set the following fields to these values:
      | Cohort      | Interns              |
      | After login | /user/preferences.php |
    And I press "Save changes"
    And I should see "/user/preferences.php" in the "Interns" "table_row"
    And I log out
    When I log in as "student1"
    Then "body#page-user-preferences" "css_element" should exist

  Scenario: A cohort's home page replaces the site home page
    Given the following config values are set as admin:
      | redirecturl | | local_redirectafterlogin |
    And I log in as "admin"
    And I navigate to "Plugins > Local plugins > Cohort rules" in site administration
    And I set the following fields to these values:
      | Cohort    | Interns            |
      | Home page | /course/index.php  |
    And I press "Save changes"
    And I log out
    When I log in as "student1"
    And I am on site homepage
    Then "body#page-course-index-category" "css_element" should exist
    # The escape restores the site's own home page setting, whatever it is.
    And I visit "/?nohomeredirect=1"
    And "body#page-course-index-category" "css_element" should not exist
    And I am on site homepage
    And "body#page-course-index-category" "css_element" should not exist

  Scenario: An off-site address is refused and a rule is deleted only after confirmation
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Cohort rules" in site administration
    And I set the following fields to these values:
      | Cohort      | Interns                   |
      | After login | https://evil.example/page |
    When I press "Save changes"
    Then I should see "Enter a page of this site"
    And I set the field "After login" to "/my/courses.php"
    And I press "Save changes"
    And I click on "Delete" "link" in the "Interns" "table_row"
    And I should see "Delete the rule of the cohort \"Interns\"?"
    And I press "Cancel"
    And I should see "/my/courses.php" in the "Interns" "table_row"
    And I click on "Delete" "link" in the "Interns" "table_row"
    And I press "Delete"
    And "Interns" "table_row" should not exist
