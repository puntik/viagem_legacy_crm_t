<?php

function owners_build_section(?Section $section = null, $for_export = false)
{
  if (!$section) $section = new Section('owners');

  $section->setItemName('vlastníků');
  $section->setTable('owners o');
  $section->setTableId('id');
  $section->setDetailUrl('index.php?url=owners/detail&amp;id=');
  $section->setExportUrl('index.php?url=owners/export');

  $section->addSelect('o.*');
  $section->addSelect('m.name as municipality_name');
  $section->addJoin('left join municipalities m on m.id = o.municipality_id');

  $section->addFilter('municipality', 'Obec', 'autocomplete', "m.name like '%{value}%'");
  $section->addFilter('type', 'Typ', 'select', "o.type = '{value}'", array('F' => 'Fyzická osoba', 'P' => 'Právnická osoba'));
  $section->addFilter('dnc', 'Neoslovovat', 'select', "o.do_not_contact = '{value}'", array('1' => 'ano', '0' => 'ne'));

  $search = get_param('search');
  $ico = do_match('/^\s*(\d{8})\s*$/', $search, 1);
  if ($ico !== false)
  {
    $section->addSQLWhereString("o.ico = '" . $ico . "'");
    $search = '';
  }
  $section->setSearch(array('o.last_name', 'o.first_name'), $search);

  $section->setSortBy("concat(o.last_name, ' ', o.first_name)", 'asc');

  return $section;
}

/*
*   Dávkové načtení údajů pro všechny řádky stránky (2 dotazy místo 2 × počet řádků).
*   Nastavuje: parcel_count, a při filtru obce také in_cnt a in_area.
*/
function owners_list_batch($rows, $section)
{
  global $db;

  $ids = array_map('intval', array_column($rows, 'id'));
  $in_list = implode(',', $ids);

  $counts = array();
  $res = $db->query("select owner_id, count(*) as cnt from ownerships where owner_id in ($in_list) group by owner_id");
  if ($res) while ($r = $res->fetch_assoc()) $counts[$r['owner_id']] = $r['cnt'];

  $in_mun = array();
  if ($section->hasFilter('municipality'))
  {
    $value = db_escape($section->getFilterValue('municipality'));
    $res = $db->query("select os.owner_id, count(*) as cnt, sum(p.area_m2 * os.share_num / os.share_den) as area
      from ownerships os
      join parcels p on p.id = os.parcel_id
      join municipalities pm on pm.id = p.municipality_id
      where os.owner_id in ($in_list) and pm.name like '%$value%'
      group by os.owner_id");
    if ($res) while ($r = $res->fetch_assoc()) $in_mun[$r['owner_id']] = $r;
  }

  foreach ($rows as $i => $r)
  {
    $rows[$i]['parcel_count'] = isset($counts[$r['id']]) ? $counts[$r['id']] : 0;

    if ($section->hasFilter('municipality'))
    {
      $rows[$i]['in_cnt'] = isset($in_mun[$r['id']]) ? $in_mun[$r['id']]['cnt'] : 0;
      $rows[$i]['in_area'] = isset($in_mun[$r['id']]) ? $in_mun[$r['id']]['area'] : 0;
    }
  }

  return $rows;
}

function owners_list_row($r, $section)
{
  $html = '<a href="index.php?url=owners/detail&amp;id=' . $r['id'] . '">' . h(owner_name($r)) . '</a>';
  if ($r['do_not_contact'] === '1') $html .= ' <span class="badge badge_red">neoslovovat</span>';
  if (strlen($r['note'])) $html .= ' <span class="badge" title="' . h($r['note']) . '">pozn.</span>';
  $r['owner_html'] = $html;

  $r['type_label'] = owner_type_label($r['type']);
  $r['birth_ico'] = $r['type'] == 'P' ? 'IČO ' . $r['ico'] : format_date($r['birth_date']);

  $r['municipality_html'] = h($r['municipality_name']);

  if ($section->hasFilter('municipality'))
  {
    if ($r['in_cnt'] > 0) $r['in_municipality'] = $r['in_cnt'] . ' <small>(' . format_area($r['in_area']) . ')</small>';
    else $r['in_municipality'] = '<span class="muted">–</span>';
  }

  if ($r['duedate'] == 0)
  {
    $r['duedate_html'] = '<span class="muted">nenastaven</span>';
  }
  else
  {
    $ts = strtotime($r['duedate']);
    $r['duedate_html'] = '<span class="' . ($ts < time() ? 'overdue' : 'planned') . '">' . date('j. n. Y', $ts) . '</span>';
  }

  if (!$r['parcel_count']) $r['_class'] = 'no_parcels';

  return $r;
}
