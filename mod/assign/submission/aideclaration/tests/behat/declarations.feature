# This file is part of Moodle - https://moodle.org/
#
# Moodle is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# Moodle is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

@mod @mod_assign @assignsubmission @assignsubmission_aideclaration @local_aitransparency
Feature: Students declare their AI use and teachers see it, group by group
  In order to be open about AI use in assessments
  As a student and a teacher
  I need to declare AI use with a submission and see the declarations

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tess      | Teacher  |
      | tutor1   | Tom       | Tutor    |
      | student1 | Sam       | Student  |
      | student2 | Sue       | Student  |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | tutor1   | C1     | teacher        |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C1     | GA       |
      | Group B | C1     | GB       |
    And the following "group members" exist:
      | user     | group |
      | tutor1   | GA    |
      | student1 | GA    |
      | student2 | GB    |
    And the following "activities" exist:
      | activity | course | name  | groupmode | submissiondrafts | assignsubmission_onlinetext_enabled | assignsubmission_aideclaration_enabled | aitp_level | aitp_declrequired |
      | assign   | C1     | Essay | 1         | 0                | 1                                   | 1                                      | guided     | 1                 |

  Scenario: A student declares no AI use and the teacher sees it
    Given I am on the "Essay" "assign activity" page logged in as student1
    And I should see "Guided use"
    When I press "Add submission"
    And I set the following fields to these values:
      | Online text          | My own essay |
      | id_aidecl_usedai_no  | 1            |
      | id_aidecl_confirm1   | 1            |
      | id_aidecl_confirm2   | 1            |
    And I press "Save changes"
    Then I should see "No AI used"
    And I am on the "Essay" "assign activity" page logged in as teacher1
    And I follow "AI declarations"
    And I should see "Sam Student"
    And I should see "No AI used"
    And I should see "Sue Student"
    And I should see "Not declared"

  Scenario: A student cannot submit without completing the declaration
    Given I am on the "Essay" "assign activity" page logged in as student1
    When I press "Add submission"
    And I set the field "Online text" to "My own essay"
    And I press "Save changes"
    Then I should see "Declare your AI use"
    And I should not see "No AI used"

  Scenario: A tutor in separate groups only sees declarations from their own group
    Given I am on the "Essay" "assign activity" page logged in as tutor1
    When I navigate to "AI declarations" in current page administration
    Then I should see "Sam Student"
    And I should not see "Sue Student"

  Scenario: Students cannot open the declarations list
    Given I am on the "Essay" "assign activity" page logged in as student1
    Then "AI declarations" "link" should not exist
