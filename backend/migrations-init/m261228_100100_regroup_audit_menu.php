<?php

use yii\db\Migration;

/**
 * Adds "Audit Review" and the submenu "Audit" under "Moderation" and moves the audit pages into the submenu.
 */
class m261228_100100_regroup_audit_menu extends Migration
{
  public function safeUp()
  {
    $this->execute("SET @parent = (SELECT id FROM mui_menu WHERE label LIKE '%Moderation%' AND parent_id IS NULL ORDER BY id LIMIT 1)");
    $this->execute("SET @pos = (SELECT COALESCE(MIN(sort_order), 0) FROM mui_menu WHERE parent_id=@parent AND url IN ('/moderation/audit/index','/moderation/audit/pairs','/moderation/audit-deleted/index','/moderation/audit-ignore/index'))");
    $this->execute("UPDATE mui_menu SET sort_order=sort_order+2 WHERE parent_id=@parent AND sort_order>=@pos");
    $this->execute("INSERT INTO mui_menu (label, url, parent_id, sort_order, visibility, enabled) VALUES ('Audit Review', '/moderation/audit-review/index', @parent, @pos, 'admin', 1)");
    $this->execute("INSERT INTO mui_menu (label, url, parent_id, sort_order, visibility, enabled) VALUES ('Audit', NULL, @parent, @pos+1, 'admin', 1)");
    $this->execute("SET @audit = LAST_INSERT_ID()");
    $this->execute("UPDATE mui_menu SET parent_id=@audit WHERE parent_id=@parent AND url IN ('/moderation/audit/index','/moderation/audit/pairs','/moderation/audit-deleted/index','/moderation/audit-ignore/index')");
  }

  public function safeDown()
  {
    $this->execute("SET @parent = (SELECT id FROM mui_menu WHERE label LIKE '%Moderation%' AND parent_id IS NULL ORDER BY id LIMIT 1)");
    $this->execute("SET @audit = (SELECT id FROM mui_menu WHERE label='Audit' AND url IS NULL AND parent_id=@parent LIMIT 1)");
    $this->execute("UPDATE mui_menu SET parent_id=@parent WHERE parent_id=@audit");
    $this->execute("DELETE FROM mui_menu WHERE id=@audit OR url='/moderation/audit-review/index'");
  }
}
