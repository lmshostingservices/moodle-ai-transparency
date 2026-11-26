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

@mod @mod_quiz @quizaccess @quizaccess_aideclaration
Feature: Students agree to the AI rules before a quiz
  In order to know the AI rules before a quiz starts
  As a student
  I need to tick the AI pledge to start my attempt

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext   |
      | Test questions   | truefalse | TF1  | First question |
    And the following "activities" exist:
      | activity | name   | course | aitp_level | aitp_declrequired |
      | quiz     | Quiz 1 | C1     | guided     | 1                 |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | TF1      | 1    |

  Scenario: The pledge must be ticked to start the quiz
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as student1
    And I should see "AI in this quiz"
    When I press "Attempt quiz"
    And I should see "I will only use GenAI in the ways allowed above."
    And I press "Start attempt"
    Then I should see "Tick this box to start the quiz."
    And I set the field "I will only use GenAI in the ways allowed above." to "1"
    And I press "Start attempt"
    And I should see "First question"
