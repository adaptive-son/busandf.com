<?php
class Counselmodel extends CI_Model
{
	public function __construct()
	{

	}

	public function get($params='', $fields='', $orderbys=''){
		$this->db->where($params);
		if( $orderbys )
		{
			foreach($orderbys as $orderby1=>$orderby2)
			{
				$this->db->order_by($orderby1, $orderby2);
			}
		}
		if( $fields ) $this->db->select($fields);

		return $this->db->get('fm_counsel');
	}
}

/* End of file Counselmodel.php */
/* Location: ./app/models/Counselmodel.php */