<?php
class TcDates extends TcBase{
	function test_add_months(){
		$this->assertFalse(Dates::AddMonths("2007-02-29",1)); // neplatne datum
		$this->assertEquals("2007-02-28",Dates::AddMonths("2007-02-28",0)); // nic se nemeni

		$this->assertEquals("2008-02-01",Dates::AddMonths("2008-01-01",1));
		$this->assertEquals("2009-01-01",Dates::AddMonths("2008-01-01",12));

		$this->assertEquals("2007-02-28",Dates::AddMonths("2007-01-31",1)); // neprestupny rok
		$this->assertEquals("2008-02-29",Dates::AddMonths("2008-01-31",1)); // prestupny rok

		$this->assertEquals("2008-01-29",Dates::AddMonths("2008-02-29",-1));
		$this->assertEquals("2007-12-29",Dates::AddMonths("2008-02-29",-2));
		$this->assertEquals("2007-01-01",Dates::AddMonths("2008-01-01",-12));

		$this->assertEquals("2007-02-28",Dates::AddMonths("2008-02-29",-12));
		$this->assertEquals("2007-01-29",Dates::AddMonths("2008-02-29",-13));

		$this->assertEquals("2000-01-01",Dates::AddMonths("2008-01-01",-12*8));
		$this->assertEquals("1999-12-01",Dates::AddMonths("2008-01-01",-12*8-1));
		$this->assertEquals("2000-02-01",Dates::AddMonths("2008-01-01",-12*8+1));
	}

	function test_add_days(){
		$this->assertFalse(Dates::AddDays("not-a-date",1));
		$this->assertEquals("2008-01-01",Dates::AddDays("2008-01-01",0));

		$this->assertEquals("2024-02-29",Dates::AddDays("2024-02-28",1));
		$this->assertEquals("2002-09-27",Dates::AddDays("2000-01-01",1000));
		$this->assertEquals("1997-04-06",Dates::AddDays("2000-01-01",-1000));

		// year must stay zero-padded to 4 digits, even for very old dates
		$this->assertEquals("0004-12-31",Dates::AddDays("0005-01-01",-1));

		// stepping past the representable year range (0001-9999) must return
		// false, not a silently corrupted/truncated date
		$this->assertEquals("9999-12-31",Dates::AddDays("9999-12-30",1));
		$this->assertFalse(Dates::AddDays("9999-12-31",1));
		$this->assertFalse(Dates::AddDays("2000-01-01",20000000));
		$this->assertFalse(Dates::AddDays(Dates::MaxDate(),1));

		$this->assertEquals("0001-12-31",Dates::AddDays("0002-01-01",-1));
		$this->assertFalse(Dates::AddDays("0001-01-01",-1));
		$this->assertFalse(Dates::AddDays("0005-01-01",-100000));
		$this->assertFalse(Dates::AddDays(Dates::MinDate(),-1));
	}

	function test_min_max_date(){
		$this->assertEquals("0001-01-01",Dates::MinDate());
		$this->assertEquals("9999-12-31",Dates::MaxDate());

		// both must be valid, representable dates
		$this->assertTrue(Dates::CheckDate(Dates::MinDate()));
		$this->assertTrue(Dates::CheckDate(Dates::MaxDate()));

		// and must be the actual edges of the representable range
		$this->assertFalse(Dates::AddDays(Dates::MinDate(),-1));
		$this->assertFalse(Dates::AddDays(Dates::MaxDate(),1));
	}

	function test_count_years(){
		$this->assertEquals(30.246575,round(Dates::CountYears("1977-07-25","2007-10-23"),6));
		$this->assertEquals(0.99726,round(Dates::CountYears("2000-03-01","2001-03-01"),5));

		$this->assertEquals(0,Dates::CountYears("2000-01-01","2000-01-01"));
		$this->assertEquals(1,Dates::CountYears("2000-01-01","2001-01-01"));

		// reversed date order -> negative result
		$this->assertEquals(-30.246575,round(Dates::CountYears("2007-10-23","1977-07-25"),6));

		// invalid input
		$this->assertNull(Dates::CountYears("not-a-date","2007-10-23"));
		$this->assertNull(Dates::CountYears("2007-10-23","not-a-date"));
	}
}
